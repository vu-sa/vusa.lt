<?php

namespace App\Services;

use App\Enums\AgendaItemType;
use App\Models\Pivots\AgendaItem;
use App\Models\Vote;
use Illuminate\Support\Collection;

class VoteStatisticsCalculator
{
    /**
     * Calculate vote statistics from a collection of votes.
     *
     * @param  Collection<int, Vote>  $votes
     * @param  bool  $requiresStudentPerspective  False for VU SA's own bodies, where the
     *                                            representatives *are* the organisation, so
     *                                            "did the students agree with the decision" and
     *                                            "was it favourable to students" have no answer.
     * @return array<string, mixed>
     */
    public function calculate(Collection $votes, bool $requiresStudentPerspective = true): array
    {
        $totalVotes = $votes->count();

        if ($totalVotes === 0) {
            return [
                'total_votes' => 0,
                'completed_votes' => 0,
                'vote_matches' => 0,
                'vote_mismatches' => 0,
                'incomplete_vote_data' => 0,
                'student_success_rate' => 0,
                'positive_outcomes' => 0,
                'negative_outcomes' => 0,
                'neutral_outcomes' => 0,
                'has_any_student_vote' => false,
                'has_any_decision' => false,
                'has_any_student_benefit' => false,
                'all_votes_complete' => false,
                'has_consensus_votes' => false,
                'consensus_votes_count' => 0,
            ];
        }

        if (! $requiresStudentPerspective) {
            return $this->decisionOnlyStatistics($votes);
        }

        $completedVotes = $votes->filter(fn ($vote) => ! empty($vote->student_vote)
            && ! empty($vote->decision)
            && ! empty($vote->student_benefit))->count();

        $voteBuckets = $votes->map(fn (Vote $vote) => $this->voteBucket($vote, true));
        $voteMatches = $voteBuckets->filter(fn (string $bucket) => in_array($bucket, ['aligned', 'consensus'], true))->count();
        $voteMismatches = $voteBuckets->filter(fn (string $bucket) => $bucket === 'misaligned')->count();
        $incompleteVoteData = $voteBuckets->filter(fn (string $bucket) => $bucket === 'unknown')->count();

        $positive = $votes->where('decision', 'positive')->count();
        $negative = $votes->where('decision', 'negative')->count();
        $neutral = $votes->where('decision', 'neutral')->count();

        $hasAnyStudentVote = $votes->contains(fn ($v) => ! empty($v->student_vote));
        $hasAnyDecision = $votes->contains(fn ($v) => ! empty($v->decision));
        $hasAnyStudentBenefit = $votes->contains(fn ($v) => ! empty($v->student_benefit));
        $allComplete = $votes->every(fn ($v) => $v->is_complete);
        $consensusVotes = $votes->filter(fn ($v) => $v->is_consensus);

        return [
            'total_votes' => $totalVotes,
            'completed_votes' => $completedVotes,
            'vote_matches' => $voteMatches,
            'vote_mismatches' => $voteMismatches,
            'incomplete_vote_data' => $incompleteVoteData,
            'student_success_rate' => round(($voteMatches / $totalVotes) * 100),
            'positive_outcomes' => $positive,
            'negative_outcomes' => $negative,
            'neutral_outcomes' => $neutral,
            'has_any_student_vote' => $hasAnyStudentVote,
            'has_any_decision' => $hasAnyDecision,
            'has_any_student_benefit' => $hasAnyStudentBenefit,
            'all_votes_complete' => $allComplete,
            'has_consensus_votes' => $consensusVotes->isNotEmpty(),
            'consensus_votes_count' => $consensusVotes->count(),
        ];
    }

    /**
     * An internal body's vote has only an outcome: there is no student position to compare it to.
     *
     * @param  Collection<int, Vote>  $votes
     * @return array<string, mixed>
     */
    private function decisionOnlyStatistics(Collection $votes): array
    {
        $withDecision = $votes->filter(fn ($vote) => ! empty($vote->decision));
        $consensusVotes = $votes->filter(fn ($vote) => $vote->is_consensus);

        return [
            'total_votes' => $votes->count(),
            'completed_votes' => $withDecision->count(),
            // Alignment is undefined without a student position; zero keeps the Typesense facet
            // domain unchanged rather than inventing a fourth status.
            'vote_matches' => 0,
            'vote_mismatches' => 0,
            'incomplete_vote_data' => $votes->count() - $withDecision->count(),
            'student_success_rate' => 0,
            'positive_outcomes' => $votes->where('decision', 'positive')->count(),
            'negative_outcomes' => $votes->where('decision', 'negative')->count(),
            'neutral_outcomes' => $votes->where('decision', 'neutral')->count(),
            'has_any_student_vote' => false,
            'has_any_decision' => $withDecision->isNotEmpty(),
            'has_any_student_benefit' => false,
            'all_votes_complete' => $withDecision->count() === $votes->count(),
            'has_consensus_votes' => $consensusVotes->isNotEmpty(),
            'consensus_votes_count' => $consensusVotes->count(),
        ];
    }

    /**
     * Calculate vote alignment status from a collection of votes.
     *
     * @param  Collection<int, Vote>  $votes
     * @return string 'all_match'|'mixed'|'all_mismatch'|'neutral'|'match'|'mismatch'|'incomplete'
     */
    public function alignmentStatus(Collection $votes, bool $requiresStudentPerspective = true): string
    {
        if ($votes->isEmpty() || ! $requiresStudentPerspective) {
            return 'neutral';
        }

        $mainVote = $votes->firstWhere('is_main', true);

        $bucket = $this->votesBucket($mainVote ? collect([$mainVote]) : $votes, true);

        return match ($bucket) {
            'aligned' => 'match',
            'misaligned' => 'mismatch',
            'unknown' => 'incomplete',
            default => $bucket,
        };
    }

    /**
     * How a meeting went, one count per agenda item and judged by the item's outcome votes.
     * Flat keys, because the search index has nested fields off.
     *
     * @param  Collection<int, AgendaItem>  $agendaItems  only the items the audience may read
     * @return array{outcome_aligned: int, outcome_misaligned: int, outcome_mixed: int, outcome_unknown: int, outcome_positive: int, outcome_negative: int, outcome_neutral: int, outcome_discussed: int, outcome_deferred: int, vote_alignment_status: string}
     */
    public function outcomeSummary(Collection $agendaItems, bool $requiresStudentPerspective = true): array
    {
        $counts = array_fill_keys(['aligned', 'misaligned', 'mixed', 'unknown', 'positive', 'negative', 'neutral', 'discussed', 'deferred'], 0);

        foreach ($agendaItems as $item) {
            $bucket = $this->outcomeBucket($item, $requiresStudentPerspective);

            if ($bucket !== null) {
                $counts[$bucket]++;
            }
        }

        return [
            ...array_combine(array_map(fn (string $key): string => "outcome_{$key}", array_keys($counts)), $counts),
            'vote_alignment_status' => $requiresStudentPerspective && $counts['mixed'] > 0 ? 'mixed' : $this->alignmentStatusFromCounts($counts['aligned'], $counts['misaligned']),
        ];
    }

    private function outcomeBucket(AgendaItem $item, bool $requiresStudentPerspective): ?string
    {
        $type = $item->type instanceof AgendaItemType ? $item->type : AgendaItemType::tryFrom((string) $item->type);

        return match ($type) {
            AgendaItemType::Informational => 'discussed',
            AgendaItemType::Deferred => 'deferred',
            AgendaItemType::Break, AgendaItemType::Withdrawn => null,
            null => 'unknown',
            default => $this->votesBucket($item->outcomeVotes(), $requiresStudentPerspective),
        };
    }

    /** @param Collection<int, Vote> $votes */
    private function votesBucket(Collection $votes, bool $requiresStudentPerspective): string
    {
        $buckets = $votes->map(fn (Vote $vote) => $this->voteBucket($vote, $requiresStudentPerspective))->unique();

        if ($buckets->isEmpty() || $buckets->contains('unknown')) {
            return 'unknown';
        }

        $bucket = $buckets->count() === 1 ? $buckets->first() : 'mixed';

        return $bucket === 'consensus' ? 'aligned' : $bucket;
    }

    private function voteBucket(Vote $vote, bool $requiresStudentPerspective): string
    {
        if (! in_array($vote->decision, ['positive', 'negative', 'neutral'], true)) {
            return 'unknown';
        }

        if (! $requiresStudentPerspective) {
            return $vote->decision;
        }

        return match (true) {
            $vote->is_consensus => 'consensus',
            $vote->decision === 'neutral' => 'neutral',
            empty($vote->student_vote) => 'unknown',
            $vote->student_vote === $vote->decision => 'aligned',
            default => 'misaligned',
        };
    }

    /**
     * Calculate vote alignment status from pre-computed statistics.
     * Used when only the counts are available, not the full vote collection.
     *
     * @return string 'all_match'|'mixed'|'all_mismatch'|'neutral'
     */
    public function alignmentStatusFromCounts(int $matches, int $mismatches): string
    {
        $total = $matches + $mismatches;

        if ($total === 0) {
            return 'neutral';
        }

        if ($mismatches === 0) {
            return 'all_match';
        }

        if ($matches === 0) {
            return 'all_mismatch';
        }

        return 'mixed';
    }
}
