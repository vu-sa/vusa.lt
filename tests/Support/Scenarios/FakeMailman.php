<?php

namespace Tests\Support\Scenarios;

use App\Models\MailingList;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Assert;

/** Mailman's REST API with rosters kept in memory, behind the real MailmanClient. */
final class FakeMailman
{
    private const string API = 'https://konf.test/3.1';

    /** @var array<string, array<string, string>> Member id by address, by Mailman list id. */
    private array $rosters = [];

    private int $lastMemberId = 0;

    public function __construct()
    {
        config([
            'services.mailman.enabled' => true,
            'services.mailman.api_url' => self::API,
            'services.mailman.username' => 'app',
            'services.mailman.password' => 'secret',
        ]);
        Http::preventStrayRequests();
        Http::fake([self::API.'/*' => $this->answer(...)]);
    }

    /** @return list<string> */
    public function roster(MailingList $list): array
    {
        $emails = array_keys($this->rosters[$list->mailmanListId()] ?? []);
        sort($emails);

        return $emails;
    }

    private function answer(Request $request): mixed
    {
        $path = substr((string) parse_url($request->url(), PHP_URL_PATH), strlen('/3.1/'));
        $route = $request->method().' '.$path;

        if (preg_match('#^GET lists/([^/]+)/roster/member$#', $route, $match)) {
            $entries = [];
            foreach ($this->rosters[$match[1]] ?? [] as $email => $memberId) {
                $entries[] = ['email' => $email, 'display_name' => null, 'member_id' => $memberId];
            }

            return Http::response(['entries' => $entries, 'total_size' => count($entries)]);
        }
        if (preg_match('#^(GET|PATCH) lists/[^/]+/config$#', $route, $match)) {
            return $match[1] === 'GET'
                ? Http::response(['send_welcome_message' => true, 'send_goodbye_message' => true])
                : Http::response(null, 204);
        }
        if ($route === 'POST members') {
            Assert::assertArrayNotHasKey($request['subscriber'], $this->rosters[$request['list_id']] ?? [], 'Subscribed twice');
            $this->rosters[$request['list_id']][$request['subscriber']] = 'member-'.(++$this->lastMemberId);

            return Http::response(null, 201);
        }
        if (preg_match('#^DELETE members/(.+)$#', $route, $match)) {
            foreach ($this->rosters as $listId => $members) {
                $this->rosters[$listId] = array_diff($members, [$match[1]]);
            }

            return Http::response(null, 204);
        }

        Assert::fail("FakeMailman does not know {$route}");
    }
}
