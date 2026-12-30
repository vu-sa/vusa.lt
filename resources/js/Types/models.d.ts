export {}
declare global {
  export namespace models {

    export interface Activity {
      // columns
      id: number
      log_name?: string | null
      description: string
      subject_type?: string | null
      event?: string | null
      subject_id?: string | null
      root_subject_type?: string | null
      root_subject_id?: string | null
      causer_type?: string | null
      causer_id?: string | null
      attribute_changes?: Record<string, unknown> | null
      properties?: Record<string, unknown> | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      root_subject?: Activity
      subject?: Activity
      causer?: Activity
      // counts
      // exists
    }

    export interface AdventDoor {
      // columns
      id: string
      year: number
      user_id: string
      day: number
      opened_at: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      user?: User
      // counts
      // exists
      user_exists: boolean
    }

    export interface AgendaItem {
      // columns
      id: string
      meeting_id: string
      created_at: string
      updated_at: string
      order: number
      brought_by_students: boolean
      type?: AgendaItemType | null
      start_time?: string | null
      end_time?: string | null
      title?: Array<unknown> | null
      description?: Array<unknown> | null
      student_position?: Array<unknown> | null
      is_private: boolean
      public_title?: Array<unknown> | null
      template?: AgendaItemTemplate | null
      template_data?: Array<unknown> | null
      confirmed_at?: string | null
      confirmed_by?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      meeting?: Meeting
      votes?: Vote[]
      main_vote?: Vote
      additional_votes?: Vote[]
      note?: AgendaItemNote
      problems?: Problem[]
      institutions?: Institution
      tenants?: Tenant
      comments?: Comment[]
      root_comments?: Comment[]
      confirmed_by?: User
      activities_as_subject?: Activity[]
      // counts
      votes_count: number
      additional_votes_count: number
      problems_count: number
      comments_count: number
      root_comments_count: number
      activities_as_subject_count: number
      // exists
      meeting_exists: boolean
      votes_exists: boolean
      main_vote_exists: boolean
      additional_votes_exists: boolean
      note_exists: boolean
      problems_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      confirmed_by_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface AgendaItemHandoff {
      // columns
      id: number
      origin_item_id: string
      institution_id: string
      agenda_item_id?: string | null
      dismissed_at?: string | null
      dismissed_by?: string | null
      notified_at?: string | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      title: string
      // relations
      origin_item?: AgendaItem
      agenda_item?: AgendaItem
      institution?: Institution
      dismissed_by?: User
      comments?: Comment[]
      root_comments?: Comment[]
      // counts
      comments_count: number
      root_comments_count: number
      // exists
      origin_item_exists: boolean
      agenda_item_exists: boolean
      institution_exists: boolean
      dismissed_by_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
    }

    export interface AgendaItemNote {
      // columns
      id: string
      agenda_item_id: string
      yjs_state?: string | null
      notes_html?: string | null
      version: number
      updated_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      agenda_item?: AgendaItem
      editor?: User
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      agenda_item_exists: boolean
      editor_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Approval {
      // columns
      id: string
      approvable_type: string
      approvable_id: string
      user_id?: string | null
      decision: ApprovalDecision
      step: number
      notes?: string | null
      reverted_at?: string | null
      reverted_by_id?: string | null
      reversion_notes?: string | null
      created_at?: string | null
      updated_at?: string | null
      user_name?: string | null
      reverted_by_name?: string | null
      // relations
      approvable?: Approval
      user?: User
      reverted_by?: User
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      user_exists: boolean
      reverted_by_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface ApprovalFlow {
      // columns
      id: string
      name: string
      flowable_type?: string | null
      flowable_id?: string | null
      steps: Array<unknown>
      is_sequential: boolean
      escalation_days?: number | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      total_steps: unknown
      // relations
      flowable?: ApprovalFlow
      // counts
      // exists
    }

    export interface Banner {
      // columns
      id: number
      title: string
      link_url: string
      lang: string
      order: number
      is_active: number
      tenant_id: number
      created_at: string
      updated_at: string
      deleted_at?: string | null
      // relations
      tenant?: Tenant
      media?: Media[]
      activities_as_subject?: Activity[]
      // counts
      media_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      media_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Cadence {
      // columns
      id: string
      start_date: string
      end_date: string
      created_at?: string | null
      updated_at?: string | null
      // mutators
      label: string
      // relations
      secretary_assignments?: InstitutionSecretary[]
      activities_as_subject?: Activity[]
      // counts
      secretary_assignments_count: number
      activities_as_subject_count: number
      // exists
      secretary_assignments_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface CadenceStart {
      // columns
      id: string
      cadence_id: string
      institution_id: string
      date: string
      meeting_id?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      institution?: Institution
      cadence?: Cadence
      meeting?: Meeting
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      institution_exists: boolean
      cadence_exists: boolean
      meeting_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Calendar {
      // columns
      id: number
      title?: Array<unknown> | null
      permalink?: Array<unknown> | null
      description?: Array<unknown> | null
      location?: Array<unknown> | null
      is_remote: boolean
      organizer?: Array<unknown> | null
      cto_url?: Array<unknown> | null
      facebook_url?: string | null
      main_image_focal_point?: string | null
      is_draft: boolean
      is_all_day: boolean
      is_international: boolean
      hero_style: CalendarHeroStyleEnum
      date: string
      end_date?: string | null
      event_type_id?: number | null
      tenant_id: number
      meeting_id?: string | null
      created_at: string
      updated_at: string
      registration_form_id?: number | null
      deleted_at?: string | null
      // mutators
      main_image_url: unknown
      main_image_media?: Array<unknown> | null
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      tenant?: Tenant
      meeting?: Meeting
      event_type?: EventType
      tags?: Tag[]
      public_urls?: PublicUrl[]
      media?: Media[]
      activities_as_subject?: Activity[]
      // counts
      tags_count: number
      public_urls_count: number
      media_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      meeting_exists: boolean
      event_type_exists: boolean
      tags_exists: boolean
      public_urls_exists: boolean
      media_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Comment {
      // columns
      id: string
      parent_id?: string | null
      thread_root_id?: string | null
      commentable_type: string
      commentable_id: string
      user_id?: string | null
      kind: CommentKind
      title?: string | null
      body: string
      metadata?: Array<unknown> | null
      mentioned_user_ids?: Array<unknown> | null
      resolved_at?: string | null
      resolved_by?: string | null
      edited_at?: string | null
      erased_at?: string | null
      created_at?: string | null
      updated_at?: string | null
      author_dutiable_id?: string | null
      // relations
      commentable?: Comment
      user?: User
      author_dutiable?: Dutiable
      parent?: Comment
      replies?: Comment[]
      thread_replies?: Comment[]
      thread_root?: Comment
      reactions?: CommentReaction[]
      poll_votes?: CommentPollVote[]
      resolver?: User
      media?: Media[]
      // counts
      replies_count: number
      thread_replies_count: number
      reactions_count: number
      poll_votes_count: number
      media_count: number
      // exists
      user_exists: boolean
      author_dutiable_exists: boolean
      parent_exists: boolean
      replies_exists: boolean
      thread_replies_exists: boolean
      thread_root_exists: boolean
      reactions_exists: boolean
      poll_votes_exists: boolean
      resolver_exists: boolean
      media_exists: boolean
    }

    export interface CommentPollVote {
      // columns
      id: string
      comment_id: string
      user_id: string
      option_id: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      comment?: Comment
      user?: User
      // counts
      // exists
      comment_exists: boolean
      user_exists: boolean
    }

    export interface CommentReaction {
      // columns
      id: string
      comment_id: string
      user_id: string
      emoji: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      comment?: Comment
      user?: User
      // counts
      // exists
      comment_exists: boolean
      user_exists: boolean
    }

    export interface Content {
      // columns
      id: number
      created_at: string
      updated_at: string
      // relations
      parts?: ContentPart[]
      news?: News
      page?: Page
      tenant_homepage_content?: TenantHomepageContent
      // counts
      parts_count: number
      // exists
      parts_exists: boolean
      news_exists: boolean
      page_exists: boolean
      tenant_homepage_content_exists: boolean
    }

    export interface ContentEditorDraft {
      // columns
      id: number
      user_id: string
      kind: string
      identity: string
      snapshot: Array<unknown>
      revision: number
      created_at?: string | null
      updated_at?: string | null
    }

    export interface ContentPart {
      // columns
      id: number
      content_id: number
      type: string
      json_content: Record<string, unknown>
      options?: Record<string, unknown> | null
      order: number
      created_at: string
      updated_at: string
      // mutators
      image_srcsets: Array<unknown>
      rendered_texts: Array<unknown>
      content_summary: unknown
      html: unknown
      // relations
      content?: Content
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      content_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface DailyDeviceMetric {
      // columns
      id: number
      date: string
      phone_logins: number
      tablet_logins: number
      desktop_logins: number
      pwa_launches: number
      created_at?: string | null
      updated_at?: string | null
    }

    export interface DailyListMetric {
      // columns
      id: number
      date: string
      list: string
      view: string
      opens: number
    }

    export interface Document {
      // columns
      id: number
      name: string
      title: string
      sharepoint_id?: string
      e_tag?: string | null
      document_date?: string | null
      institution_id?: string | null
      meeting_id?: string | null
      content_type?: string | null
      language?: string | null
      summary?: string | null
      anonymous_url?: string | null
      link_url?: string | null
      sharepoint_permission_id?: string | null
      status: DocumentStatus
      removed_from_sharepoint_at?: string | null
      published_at?: string | null
      published_by?: string | null
      sharepoint_site_id?: string
      sharepoint_list_id?: string
      sharepoint_drive_item_id?: string | null
      sharepoint_path?: string | null
      sharepoint_web_url?: string | null
      sharepoint_modified_at?: string | null
      sharepoint_institution_label?: string | null
      created_at?: string
      checked_at?: string | null
      sync_status: string
      sync_error_message?: string | null
      sync_attempts: boolean
      last_sync_attempt_at?: string | null
      updated_at?: string
      effective_date?: string | null
      expiration_date?: string | null
      thumbnail_path?: string | null
      thumbnail_etag?: string | null
      // mutators
      language_code: string
      is_in_effect: unknown
      // relations
      meeting?: Meeting
      institution?: Institution
      content?: DocumentContent
      knowledge_item_sources?: KnowledgeItemSource[]
      tenant?: Tenant
      activities_as_subject?: Activity[]
      // counts
      knowledge_item_sources_count: number
      activities_as_subject_count: number
      // exists
      meeting_exists: boolean
      institution_exists: boolean
      content_exists: boolean
      knowledge_item_sources_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface DocumentContent {
      // columns
      id: number
      document_id: number
      text?: string | null
      status: DocumentContentStatus
      source_ctag?: string | null
      extracted_at?: string | null
      error?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      document?: Document
      // counts
      // exists
      document_exists: boolean
    }

    export interface Dutiable {
      // columns
      id: string
      via_dutiable_id?: string | null
      duty_id: string
      tenant_id?: number | null
      dutiable_id: string
      dutiable_type: string
      start_date: string
      end_date?: string | null
      study_program_note?: Array<unknown> | null
      additional_email?: string | null
      additional_photo?: string | null
      additional_photo_focal_point?: string | null
      description?: Array<unknown> | null
      use_original_duty_name: boolean
      created_at: string
      updated_at: string
      ended_by_institution_deactivation?: boolean
      assignment_origin: string
      languages?: string[] | null
      study_degrees?: string[] | null
      photo_media_id?: number | null
      curator_lead_photo_media_id?: number | null
      // mutators
      study_program_ids: unknown
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      photo_media?: Media
      curator_lead_photo_media?: Media
      dutiable?: Dutiable
      duty?: Duty
      study_programs?: StudyProgram[]
      user?: User
      tenant?: Tenant
      via_dutiable?: Dutiable
      derived_dutiables?: Dutiable[]
      tenants?: Tenant
      activities_as_subject?: Activity[]
      // counts
      study_programs_count: number
      derived_dutiables_count: number
      activities_as_subject_count: number
      // exists
      photo_media_exists: boolean
      curator_lead_photo_media_exists: boolean
      duty_exists: boolean
      study_programs_exists: boolean
      user_exists: boolean
      tenant_exists: boolean
      via_dutiable_exists: boolean
      derived_dutiables_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Duty {
      // columns
      id: string
      name?: Array<unknown> | null
      description?: Array<unknown> | null
      institution_id: string
      order: number
      email?: string | null
      contacts_grouping: string
      places_to_occupy?: number | null
      is_active: boolean
      created_at: string
      updated_at: string
      deleted_at?: string | null
      archived_at?: string | null
      base_duty_id?: string | null
      cadence_institution_id?: string | null
      // mutators
      force_delete_blocked_reason: string
      has_protocol: boolean
      has_report: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      is_archived: boolean
      // relations
      dutiables?: Dutiable[]
      users?: User[]
      current_users?: User[]
      current_or_upcoming_users?: User[]
      previous_users?: User[]
      responsibility_exemptions?: ResponsibilityExemption[]
      responsibility_grants?: ResponsibilityGrant[]
      types?: DutyType[]
      base_duty?: Duty
      nested_duties?: Duty[]
      cadence_institution?: Institution
      institution?: Institution
      archive_institution?: Institution
      tenants?: Tenant
      meetings?: Meeting
      documents?: Document
      agenda_items?: AgendaItem
      tasks?: Task
      reservations?: Reservation
      resources?: Resource
      ex_officio_target_duties?: Duty[]
      ex_officio_source_duties?: Duty[]
      former_names?: DutyName[]
      predecessors?: Duty[]
      predecessor_links?: DutySuccession[]
      successors?: Duty[]
      assignable_tenants?: Tenant[]
      comments?: Comment[]
      root_comments?: Comment[]
      roles?: Role[]
      teams?: Permission[]
      permissions?: Permission[]
      fileable_files?: FileableFile[]
      available_files?: FileableFile[]
      activities_as_subject?: Activity[]
      notifications?: DatabaseNotification[]
      // counts
      dutiables_count: number
      users_count: number
      current_users_count: number
      current_or_upcoming_users_count: number
      previous_users_count: number
      responsibility_exemptions_count: number
      responsibility_grants_count: number
      types_count: number
      nested_duties_count: number
      ex_officio_target_duties_count: number
      ex_officio_source_duties_count: number
      former_names_count: number
      predecessors_count: number
      predecessor_links_count: number
      successors_count: number
      assignable_tenants_count: number
      comments_count: number
      root_comments_count: number
      roles_count: number
      teams_count: number
      permissions_count: number
      fileable_files_count: number
      available_files_count: number
      activities_as_subject_count: number
      notifications_count: number
      // exists
      dutiables_exists: boolean
      users_exists: boolean
      current_users_exists: boolean
      current_or_upcoming_users_exists: boolean
      previous_users_exists: boolean
      responsibility_exemptions_exists: boolean
      responsibility_grants_exists: boolean
      types_exists: boolean
      base_duty_exists: boolean
      nested_duties_exists: boolean
      cadence_institution_exists: boolean
      institution_exists: boolean
      archive_institution_exists: boolean
      ex_officio_target_duties_exists: boolean
      ex_officio_source_duties_exists: boolean
      former_names_exists: boolean
      predecessors_exists: boolean
      predecessor_links_exists: boolean
      successors_exists: boolean
      assignable_tenants_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      roles_exists: boolean
      teams_exists: boolean
      permissions_exists: boolean
      fileable_files_exists: boolean
      available_files_exists: boolean
      activities_as_subject_exists: boolean
      notifications_exists: boolean
    }

    export interface DutyDutyType {
      // columns
      duty_id: string
      duty_type_id: number
      // relations
      duty?: Duty
      type?: DutyType
      // counts
      // exists
      duty_exists: boolean
      type_exists: boolean
    }

    export interface DutyName {
      // columns
      id: string
      duty_id: string
      name: Array<unknown>
      used_until: string
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      duty?: Duty
      // counts
      // exists
      duty_exists: boolean
    }

    export interface DutySuccession {
      // columns
      id: number
      predecessor_id: string
      successor_id: string
      effective_on: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      predecessor?: Duty
      successor?: Duty
      // counts
      // exists
      predecessor_exists: boolean
      successor_exists: boolean
    }

    export interface DutyType {
      // columns
      id: number
      parent_id?: number | null
      title?: Array<unknown> | null
      description?: Array<unknown> | null
      extra_attributes?: Array<unknown> | null
      created_at?: string | null
      updated_at?: string | null
      deleted_at?: string | null
      archived_at?: string | null
      // mutators
      force_delete_blocked_reason: string
      is_archived: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      duties?: Duty[]
      roles?: Role[]
      responsibility_grants?: ResponsibilityGrant[]
      parent?: DutyType
      descendants?: DutyType[]
      recursive_descendants?: DutyType[]
      recursive_parent?: DutyType
      activities_as_subject?: Activity[]
      // counts
      duties_count: number
      roles_count: number
      responsibility_grants_count: number
      descendants_count: number
      recursive_descendants_count: number
      activities_as_subject_count: number
      // exists
      duties_exists: boolean
      roles_exists: boolean
      responsibility_grants_exists: boolean
      parent_exists: boolean
      descendants_exists: boolean
      recursive_descendants_exists: boolean
      recursive_parent_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Emblem {
      // columns
      id: number
      alias: string
      name: Array<unknown>
      description: Array<unknown>
      hung_line?: Array<unknown> | null
      tenant_id?: number | null
      used_from?: number | null
      used_until?: number | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      tenant?: Tenant
      // counts
      // exists
      tenant_exists: boolean
    }

    export interface EventType {
      // columns
      id: number
      name: Array<unknown>
      slug: string
      description?: Array<unknown> | null
      is_active: boolean
      sort_order: number
      created_at?: string | null
      updated_at?: string | null
      deleted_at?: string | null
      // mutators
      force_delete_blocked_reason: string
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      calendar_events?: Calendar[]
      activities_as_subject?: Activity[]
      // counts
      calendar_events_count: number
      activities_as_subject_count: number
      // exists
      calendar_events_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface FieldResponse {
      // columns
      id: number
      registration_id: number
      form_field_id: number
      response: Array<unknown>
      created_at: string
      updated_at: string
      // relations
      registration?: Registration
      form_field?: FormField
      // counts
      // exists
      registration_exists: boolean
      form_field_exists: boolean
    }

    export interface File {
    }

    export interface FileableFile {
      // columns
      id: string
      fileable_type: string
      fileable_id: string
      sharepoint_id: string
      sharepoint_path?: string | null
      name: string
      file_type?: string | null
      mime_type?: string | null
      size_bytes?: number | null
      file_date?: string | null
      description?: string | null
      public_link?: string | null
      public_link_permission_id?: string | null
      public_link_expires_at?: string | null
      last_synced_at?: string | null
      deleted_externally_at?: string | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      formatted_size: unknown
      file_type_label: unknown
      // relations
      fileable?: FileableFile
      // counts
      // exists
    }

    export interface Form {
      // columns
      id: string
      name: Array<unknown>
      description?: Array<unknown> | null
      tenant_id: number
      path?: Array<unknown> | null
      publish_time?: string | null
      created_at: string
      updated_at: string
      deleted_at?: string | null
      close_time?: string | null
      closed_message?: Array<unknown> | null
      is_anonymous: boolean
      // mutators
      force_delete_blocked_reason: string
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      form_fields?: FormField[]
      registrations?: Registration[]
      tenant?: Tenant
      comments?: Comment[]
      root_comments?: Comment[]
      activities_as_subject?: Activity[]
      // counts
      form_fields_count: number
      registrations_count: number
      comments_count: number
      root_comments_count: number
      activities_as_subject_count: number
      // exists
      form_fields_exists: boolean
      registrations_exists: boolean
      tenant_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface FormField {
      // columns
      id: number
      form_id: string
      label: Array<unknown>
      description?: Array<unknown> | null
      type: string
      subtype?: string | null
      options?: Array<unknown> | null
      is_required: boolean
      order: number
      default_value?: Array<unknown> | null
      placeholder?: Array<unknown> | null
      use_model_options: boolean
      option_source?: FormOptionSource | null
      created_at: string
      updated_at: string
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      form?: Form
      field_responses?: FieldResponse[]
      activities_as_subject?: Activity[]
      // counts
      field_responses_count: number
      activities_as_subject_count: number
      // exists
      form_exists: boolean
      field_responses_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Goal {
      // columns
      id: string
      tenant_id: number
      cadence_id?: string | null
      responsible_duty_id?: string | null
      title: Array<unknown>
      description?: Array<unknown> | null
      expected_result?: Array<unknown> | null
      evaluation?: Array<unknown> | null
      status: GoalStatus
      is_public: boolean
      created_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      tenant?: Tenant
      cadence?: Cadence
      responsible_duty?: Duty
      created_by?: User
      problems?: Problem[]
      steps?: Step[]
      activities_as_subject?: Activity[]
      // counts
      problems_count: number
      steps_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      cadence_exists: boolean
      responsible_duty_exists: boolean
      created_by_exists: boolean
      problems_exists: boolean
      steps_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Institution {
      // columns
      id: string
      name?: Array<unknown> | null
      short_name?: Array<unknown> | null
      alias: string
      description?: Array<unknown> | null
      address?: Array<unknown> | null
      phone?: string | null
      email?: string | null
      working_hours?: Array<unknown> | null
      website?: string | null
      logo_url?: string | null
      facebook_url?: string | null
      instagram_url?: string | null
      tenant_id?: number | null
      is_active: boolean
      meeting_periodicity_days?: unknown | null
      created_at: string
      updated_at: string
      deleted_at?: string | null
      archived_at?: string | null
      is_public: boolean
      cadence_institution_id?: string | null
      // mutators
      maybe_short_name: unknown
      governance_scope: unknown
      has_public_meetings: unknown
      force_delete_blocked_reason: string
      is_archived: boolean
      has_protocol: boolean
      has_report: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      duties?: Duty[]
      cadence_starts?: CadenceStart[]
      cadence_institution?: Institution
      cadence_duty_followers?: Duty[]
      cadence_institution_followers?: Institution[]
      types?: InstitutionType[]
      responsibility_grants?: ResponsibilityGrant[]
      study_programs?: StudyProgram[]
      tenant?: Tenant
      public_urls?: PublicUrl[]
      tenants?: Tenant
      documents?: Document[]
      check_ins?: InstitutionCheckIn[]
      active_check_ins?: InstitutionCheckIn[]
      meetings?: Meeting[]
      problems?: Problem[]
      tasks_from_meetings?: Task
      users?: User
      followers?: User[]
      secretaries?: User[]
      secretary_assignments?: InstitutionSecretary[]
      outgoing_links?: InstitutionLink[]
      incoming_links?: InstitutionLink[]
      predecessors?: Institution[]
      predecessor_links?: InstitutionSuccession[]
      successors?: Institution[]
      comments?: Comment[]
      root_comments?: Comment[]
      media?: Media[]
      fileable_files?: FileableFile[]
      available_files?: FileableFile[]
      tasks?: Task[]
      activities_as_subject?: Activity[]
      // counts
      duties_count: number
      cadence_starts_count: number
      cadence_duty_followers_count: number
      cadence_institution_followers_count: number
      types_count: number
      responsibility_grants_count: number
      study_programs_count: number
      public_urls_count: number
      documents_count: number
      check_ins_count: number
      active_check_ins_count: number
      meetings_count: number
      problems_count: number
      followers_count: number
      secretaries_count: number
      secretary_assignments_count: number
      outgoing_links_count: number
      incoming_links_count: number
      predecessors_count: number
      predecessor_links_count: number
      successors_count: number
      comments_count: number
      root_comments_count: number
      media_count: number
      fileable_files_count: number
      available_files_count: number
      tasks_count: number
      activities_as_subject_count: number
      // exists
      duties_exists: boolean
      cadence_starts_exists: boolean
      cadence_institution_exists: boolean
      cadence_duty_followers_exists: boolean
      cadence_institution_followers_exists: boolean
      types_exists: boolean
      responsibility_grants_exists: boolean
      study_programs_exists: boolean
      tenant_exists: boolean
      public_urls_exists: boolean
      tenants_exists: boolean
      documents_exists: boolean
      check_ins_exists: boolean
      active_check_ins_exists: boolean
      meetings_exists: boolean
      problems_exists: boolean
      followers_exists: boolean
      secretaries_exists: boolean
      secretary_assignments_exists: boolean
      outgoing_links_exists: boolean
      incoming_links_exists: boolean
      predecessors_exists: boolean
      predecessor_links_exists: boolean
      successors_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      media_exists: boolean
      fileable_files_exists: boolean
      available_files_exists: boolean
      tasks_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface InstitutionActivityRequest {
      // columns
      id: string
      send_id: string
      institution_id: string
      recipient_id: string
      requested_by_id?: string | null
      task_id?: string | null
      period_start: string
      note?: string | null
      answer?: InstitutionActivityAnswer | null
      answered_at?: string | null
      resolved_at?: string | null
      meeting_id?: string | null
      check_in_id?: string | null
      expires_at: string
      created_at?: string | null
      updated_at?: string | null
      campaign_type: InstitutionActivityCampaign
      period_end?: string | null
      locale?: string | null
      resolution_source?: string | null
      resolved_by_request_id?: string | null
      // relations
      institution?: Institution
      recipient?: User
      requested_by?: User
      task?: Task
      meeting?: Meeting
      check_in?: InstitutionCheckIn
      resolved_by_request?: InstitutionActivityRequest
      meetings?: Meeting[]
      check_ins?: InstitutionCheckIn[]
      // counts
      meetings_count: number
      check_ins_count: number
      // exists
      institution_exists: boolean
      recipient_exists: boolean
      requested_by_exists: boolean
      task_exists: boolean
      meeting_exists: boolean
      check_in_exists: boolean
      resolved_by_request_exists: boolean
      meetings_exists: boolean
      check_ins_exists: boolean
    }

    export interface InstitutionCheckIn {
      // columns
      id: string
      tenant_id?: number | null
      institution_id: string
      user_id: string
      start_date: string
      end_date: string
      note?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      institution?: Institution
      user?: User
      tenant?: Tenant
      // counts
      // exists
      institution_exists: boolean
      user_exists: boolean
      tenant_exists: boolean
    }

    export interface InstitutionFollow {
      // columns
      id: string
      user_id: string
      institution_id: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      user?: User
      institution?: Institution
      // counts
      // exists
      user_exists: boolean
      institution_exists: boolean
    }

    export interface InstitutionInstitutionType {
      // columns
      institution_id: string
      institution_type_id: number
    }

    export interface InstitutionLink {
      // columns
      id: number
      source_institution_id: string
      target_institution_id: string
      kind: InstitutionRelationKind
      mutual: boolean
      created_at?: string | null
      updated_at?: string | null
      passes?: Array<unknown> | null
      // relations
      source?: Institution
      target?: Institution
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      source_exists: boolean
      target_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface InstitutionMeeting {
      // columns
      institution_id: string
      meeting_id: string
      created_at: string
      updated_at: string
    }

    export interface InstitutionSecretary {
      // columns
      id: string
      institution_id: string
      cadence_id: string
      user_id: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      institution?: Institution
      cadence?: Cadence
      user?: User
      // counts
      // exists
      institution_exists: boolean
      cadence_exists: boolean
      user_exists: boolean
    }

    export interface InstitutionStatusSnapshot {
      // columns
      id: number
      taken_on: string
      tenant_id: number
      all: number
      needs_attention: number
      overdue: number
      approaching: number
      no_activity: number
      recent_check_in: number
      current: number
      meetings_held: number
      meetings_registered: number
      check_ins_registered: number
      entered_attention: number
      left_attention: number
      is_reconstructed: boolean
      created_at?: string | null
      updated_at?: string | null
      institution_statuses?: Array<unknown> | null
      meeting_ids?: Array<unknown> | null
      population_added: number
      population_removed: number
      // relations
      tenant?: Tenant
      // counts
      // exists
      tenant_exists: boolean
    }

    export interface InstitutionSuccession {
      // columns
      id: number
      predecessor_id: string
      successor_id: string
      effective_on: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      predecessor?: Institution
      successor?: Institution
      // counts
      // exists
      predecessor_exists: boolean
      successor_exists: boolean
    }

    export interface InstitutionType {
      // columns
      id: number
      parent_id?: number | null
      title?: Array<unknown> | null
      short_name?: Array<unknown> | null
      description?: Array<unknown> | null
      slug?: string | null
      extra_attributes?: Array<unknown> | null
      created_at?: string | null
      updated_at?: string | null
      deleted_at?: string | null
      archived_at?: string | null
      // mutators
      force_delete_blocked_reason: string
      is_archived: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      institutions?: Institution[]
      outgoing_links?: InstitutionTypeLink[]
      incoming_links?: InstitutionTypeLink[]
      parent?: InstitutionType
      descendants?: InstitutionType[]
      recursive_descendants?: InstitutionType[]
      recursive_parent?: InstitutionType
      activities_as_subject?: Activity[]
      // counts
      institutions_count: number
      outgoing_links_count: number
      incoming_links_count: number
      descendants_count: number
      recursive_descendants_count: number
      activities_as_subject_count: number
      // exists
      institutions_exists: boolean
      outgoing_links_exists: boolean
      incoming_links_exists: boolean
      parent_exists: boolean
      descendants_exists: boolean
      recursive_descendants_exists: boolean
      recursive_parent_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface InstitutionTypeLink {
      // columns
      id: number
      source_type_id: number
      target_type_id: number
      kind: InstitutionRelationKind
      mutual: boolean
      scope: InstitutionTypeLinkScope
      created_at?: string | null
      updated_at?: string | null
      passes?: Array<unknown> | null
      // relations
      source?: InstitutionType
      target?: InstitutionType
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      source_exists: boolean
      target_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface KnowledgeItem {
      // columns
      id: string
      key?: string | null
      kind: KnowledgeItemKind
      knowledge_section_id?: string | null
      tenant_id?: number | null
      title: Array<unknown>
      abbreviation?: Array<unknown> | null
      summary?: Array<unknown> | null
      description?: Array<unknown> | null
      order: number
      is_active: boolean
      reviewed_at?: string | null
      created_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      sources?: KnowledgeItemSource[]
      structure_nodes?: KnowledgeItemStructureNode[]
      progress?: LearningProgress[]
      audiences?: LearningAudience[]
      section?: KnowledgeSection
      outgoing_links?: KnowledgeItem[]
      incoming_links?: KnowledgeItem[]
      subjects?: KnowledgeItemSubject[]
      tenant?: Tenant
      created_by?: User
      comments?: Comment[]
      root_comments?: Comment[]
      activities_as_subject?: Activity[]
      // counts
      sources_count: number
      structure_nodes_count: number
      progress_count: number
      audiences_count: number
      outgoing_links_count: number
      incoming_links_count: number
      subjects_count: number
      comments_count: number
      root_comments_count: number
      activities_as_subject_count: number
      // exists
      sources_exists: boolean
      structure_nodes_exists: boolean
      progress_exists: boolean
      audiences_exists: boolean
      section_exists: boolean
      outgoing_links_exists: boolean
      incoming_links_exists: boolean
      subjects_exists: boolean
      tenant_exists: boolean
      created_by_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface KnowledgeItemSource {
      // columns
      id: number
      knowledge_item_id: string
      locale: string
      document_id?: number | null
      url?: string | null
      created_at?: string | null
      updated_at?: string | null
      checked_at?: string | null
      check_status?: number | null
      check_failures: boolean
      content_version?: string | null
      thumbnail_path?: string | null
      thumbnail_version?: string | null
      // relations
      item?: KnowledgeItem
      document?: Document
      // counts
      // exists
      item_exists: boolean
      document_exists: boolean
    }

    export interface KnowledgeItemStructureNode {
      // columns
      id: number
      knowledge_item_id: string
      graph: string
      node?: string | null
      order: number
      created_at?: string | null
      updated_at?: string | null
      // relations
      item?: KnowledgeItem
      // counts
      // exists
      item_exists: boolean
    }

    export interface KnowledgeItemSubject {
      // columns
      id: number
      knowledge_item_id: string
      subject_type: string
      subject_id: string
      // relations
      item?: KnowledgeItem
      subject?: KnowledgeItemSubject
      // counts
      // exists
      item_exists: boolean
    }

    export interface KnowledgeSection {
      // columns
      id: string
      title: Array<unknown>
      description?: Array<unknown> | null
      order: number
      tenant_id?: number | null
      created_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      items?: KnowledgeItem[]
      tenant?: Tenant
      activities_as_subject?: Activity[]
      // counts
      items_count: number
      activities_as_subject_count: number
      // exists
      items_exists: boolean
      tenant_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface LearningAudience {
      // columns
      id: string
      audienceable_type: string
      audienceable_id: string
      type: LearningAudienceType
      source_id?: string | null
      tenant_id?: number | null
      importance: LearningImportance
      stage?: LearningStage | null
      order: number
      created_at?: string | null
      updated_at?: string | null
      // relations
      audienceable?: LearningAudience
      tenant?: Tenant
      duty_type?: DutyType
      institution_type?: InstitutionType
      responsibility?: Role
      duty?: Duty
      institution?: Institution
      purpose_role?: Role
      // counts
      // exists
      tenant_exists: boolean
      duty_type_exists: boolean
      institution_type_exists: boolean
      responsibility_exists: boolean
      duty_exists: boolean
      institution_exists: boolean
      purpose_role_exists: boolean
    }

    export interface LearningProgress {
      // columns
      id: number
      progressable_type: string
      progressable_id: string
      user_id: string
      status: LearningProgressStatus
      completed_at: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      progressable?: LearningProgress
      user?: User
      // counts
      // exists
      user_exists: boolean
    }

    export interface LearningStep {
      // columns
      id: string
      key?: string | null
      is_system: boolean
      kind: LearningStepKind
      area: LearningStepArea
      title?: Array<unknown> | null
      description?: Array<unknown> | null
      action_label?: Array<unknown> | null
      action_url?: Array<unknown> | null
      order: number
      is_active: boolean
      reviewed_at?: string | null
      created_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      progress?: LearningProgress[]
      audiences?: LearningAudience[]
      created_by?: User
      activities_as_subject?: Activity[]
      // counts
      progress_count: number
      audiences_count: number
      activities_as_subject_count: number
      // exists
      progress_exists: boolean
      audiences_exists: boolean
      created_by_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface LecturerReview {
      // columns
      id: string
      study_set_course_id: string
      lecturer: Array<unknown>
      comment: Array<unknown>
      is_visible: boolean
      created_at: string
      updated_at: string
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      course?: StudySetCourse
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      course_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface MailingList {
      // columns
      id: string
      tenant_id: number
      address: string
      mailman_list_id?: string | null
      display_name: string
      description?: string | null
      mode: MailingListMode
      archive_policy?: string | null
      member_count: number
      posts_last_year: number
      last_post_at?: string | null
      last_synced_at?: string | null
      last_sync_status?: MailingListSyncStatus | null
      last_sync_error?: string | null
      archive_fetched_at?: string | null
      created_at?: string | null
      updated_at?: string | null
      archive_head_hash?: string | null
      archive_backfill_offset: number
      archive_backfill_total: number
      archive_backfilled_at?: string | null
      pending_delivery_settings?: Array<unknown> | null
      archive_pending_messages?: Array<unknown> | null
      // relations
      tenant?: Tenant
      sources?: MailingListSource[]
      exclusions?: MailingListExclusion[]
      members?: MailingListMember[]
      messages?: MailingListMessage[]
      activities_as_subject?: Activity[]
      // counts
      sources_count: number
      exclusions_count: number
      members_count: number
      messages_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      sources_exists: boolean
      exclusions_exists: boolean
      members_exists: boolean
      messages_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface MailingListExclusion {
      // columns
      id: string
      mailing_list_id: string
      user_id?: string | null
      email: string
      note?: string | null
      created_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      mailing_list?: MailingList
      user?: User
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      mailing_list_exists: boolean
      user_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface MailingListMember {
      // columns
      id: number
      mailing_list_id: string
      email: string
      display_name?: string | null
      user_id?: string | null
      reasons?: Array<unknown> | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      mailing_list?: MailingList
      user?: User
      // counts
      // exists
      mailing_list_exists: boolean
      user_exists: boolean
    }

    export interface MailingListMessage {
      // columns
      id: number
      mailing_list_id: string
      message_id_hash: string
      thread_id?: string | null
      subject?: string | null
      sender_name?: string | null
      sender_email?: string | null
      sent_at?: string | null
      body_text?: string | null
      attachments?: Array<unknown> | null
      url?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      mailing_list?: MailingList
      // counts
      // exists
      mailing_list_exists: boolean
    }

    export interface MailingListSource {
      // columns
      id: string
      mailing_list_id: string
      type: MailingListSourceType
      source_id?: string | null
      filters?: Array<unknown> | null
      address_mode: MailingListAddressMode
      email?: string | null
      display_name?: string | null
      note?: string | null
      expires_on?: string | null
      created_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      mailing_list?: MailingList
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      mailing_list_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Meeting {
      // columns
      id: string
      title: string
      type?: MeetingType | null
      meeting_kind?: MeetingKind | null
      start_time: string
      end_time?: string | null
      created_at: string
      updated_at: string
      deleted_at?: string | null
      description?: Array<unknown> | null
      // mutators
      is_joint: unknown
      is_public: unknown
      outcome_summary: Array<unknown>
      type_label: unknown
      type_slug: unknown
      completion_status: unknown
      requires_student_perspective: boolean
      has_calendar_event: unknown
      has_protocol: boolean
      has_report: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      agenda_items?: AgendaItem[]
      institutions?: Institution[]
      calendar_event?: Calendar
      documents?: Document[]
      users?: User
      tenants?: Tenant
      comments?: Comment[]
      root_comments?: Comment[]
      fileable_files?: FileableFile[]
      available_files?: FileableFile[]
      tasks?: Task[]
      activities_as_subject?: Activity[]
      // counts
      agenda_items_count: number
      institutions_count: number
      documents_count: number
      comments_count: number
      root_comments_count: number
      fileable_files_count: number
      available_files_count: number
      tasks_count: number
      activities_as_subject_count: number
      // exists
      agenda_items_exists: boolean
      institutions_exists: boolean
      calendar_event_exists: boolean
      documents_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      fileable_files_exists: boolean
      available_files_exists: boolean
      tasks_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Model {
    }

    export interface Navigation {
      // columns
      id: number
      parent_id: number
      padalinys_id: number
      name: string
      lang: string
      url: string
      order: number
      is_active: boolean
      extra_attributes?: Array<unknown> | null
      created_at?: string
      updated_at?: string
      deleted_at?: string | null
      // relations
      user?: User
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      user_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface News {
      // columns
      id: number
      title: string
      permalink?: string | null
      short: string
      lang: string
      other_lang_id?: number | null
      content_id: number
      important: boolean
      tenant_id: number
      publish_time?: string | null
      main_points?: string | null
      highlights?: Array<unknown> | null
      show_breadcrumbs: boolean
      read_more?: string | null
      draft?: boolean | null
      created_at: string
      updated_at: string
      last_edited_at?: string | null
      deleted_at?: string | null
      // relations
      user?: User
      tenant?: Tenant
      other_language_news?: News
      tags?: Tag[]
      content?: Content
      public_urls?: PublicUrl[]
      media?: Media[]
      activities_as_subject?: Activity[]
      // counts
      tags_count: number
      public_urls_count: number
      media_count: number
      activities_as_subject_count: number
      // exists
      user_exists: boolean
      tenant_exists: boolean
      other_language_news_exists: boolean
      tags_exists: boolean
      content_exists: boolean
      public_urls_exists: boolean
      media_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface NotificationDigestQueue {
      // columns
      id: number
      user_id: string
      notification_id?: string | null
      notification_class: string
      category: string
      data: Array<unknown>
      created_at?: string | null
      updated_at?: string | null
      // relations
      user?: User
      // counts
      // exists
      user_exists: boolean
    }

    export interface Page {
      // columns
      id: number
      title: string
      permalink?: string | null
      lang: string
      other_lang_id?: number | null
      content_id: number
      parent_id?: number | null
      sort_order: number
      is_active: boolean
      highlights?: Array<unknown> | null
      show_table_of_contents: boolean
      show_title: boolean
      show_breadcrumbs: boolean
      meta_description?: string | null
      tenant_id: number
      created_at: string
      updated_at: string
      last_edited_at?: string | null
      deleted_at?: string | null
      // relations
      tenant?: Tenant
      other_language_page?: Page
      parent?: Page
      children?: Page[]
      tags?: Tag[]
      content?: Content
      public_urls?: PublicUrl[]
      media?: Media[]
      activities_as_subject?: Activity[]
      // counts
      children_count: number
      tags_count: number
      public_urls_count: number
      media_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      other_language_page_exists: boolean
      parent_exists: boolean
      children_exists: boolean
      tags_exists: boolean
      content_exists: boolean
      public_urls_exists: boolean
      media_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface PendingUpload {
      // columns
      id: string
      user_id: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      user?: User
      media?: Media[]
      // counts
      media_count: number
      // exists
      user_exists: boolean
      media_exists: boolean
    }

    export interface Permission {
      // columns
      id: string
      name: string
      guard_name: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      roles?: Role[]
      users?: User[]
      teams?: Permission[]
      permissions?: Permission[]
      // counts
      roles_count: number
      users_count: number
      teams_count: number
      permissions_count: number
      // exists
      roles_exists: boolean
      users_exists: boolean
      teams_exists: boolean
      permissions_exists: boolean
    }

    export interface Problem {
      // columns
      id: string
      title: Array<unknown>
      description: Array<unknown>
      solution?: Array<unknown> | null
      steps_taken?: Array<unknown> | null
      tenant_id: number
      created_by: string
      responsible_user_id?: string | null
      occurred_at: string
      resolved_at?: string | null
      status: string
      created_at: string
      updated_at: string
      deleted_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      tenant?: Tenant
      created_by?: User
      responsible_user?: User
      categories?: ProblemCategory[]
      institutions?: Institution[]
      agenda_items?: AgendaItem[]
      goals?: Goal[]
      steps?: Step[]
      comments?: Comment[]
      root_comments?: Comment[]
      activities_as_subject?: Activity[]
      // counts
      categories_count: number
      institutions_count: number
      agenda_items_count: number
      goals_count: number
      steps_count: number
      comments_count: number
      root_comments_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      created_by_exists: boolean
      responsible_user_exists: boolean
      categories_exists: boolean
      institutions_exists: boolean
      agenda_items_exists: boolean
      goals_exists: boolean
      steps_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface ProblemCategory {
      // columns
      id: number
      name: Array<unknown>
      slug: string
      description?: Array<unknown> | null
      created_at: string
      updated_at: string
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      problems?: Problem[]
      activities_as_subject?: Activity[]
      // counts
      problems_count: number
      activities_as_subject_count: number
      // exists
      problems_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface PublicInstitution {
      // columns
      id: string
      name?: Array<unknown> | null
      short_name?: Array<unknown> | null
      alias: string
      description?: Array<unknown> | null
      address?: Array<unknown> | null
      phone?: string | null
      email?: string | null
      working_hours?: Array<unknown> | null
      website?: string | null
      logo_url?: string | null
      facebook_url?: string | null
      instagram_url?: string | null
      tenant_id?: number | null
      is_active: boolean
      meeting_periodicity_days?: unknown | null
      created_at: string
      updated_at: string
      deleted_at?: string | null
      archived_at?: string | null
      is_public: boolean
      cadence_institution_id?: string | null
      // mutators
      maybe_short_name: unknown
      governance_scope: unknown
      has_public_meetings: unknown
      force_delete_blocked_reason: string
      is_archived: boolean
      has_protocol: boolean
      has_report: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      types?: InstitutionType[]
      duties?: Duty[]
      meetings?: Meeting[]
      cadence_starts?: CadenceStart[]
      cadence_institution?: Institution
      cadence_duty_followers?: Duty[]
      cadence_institution_followers?: Institution[]
      responsibility_grants?: ResponsibilityGrant[]
      study_programs?: StudyProgram[]
      tenant?: Tenant
      public_urls?: PublicUrl[]
      tenants?: Tenant
      documents?: Document[]
      check_ins?: InstitutionCheckIn[]
      active_check_ins?: InstitutionCheckIn[]
      problems?: Problem[]
      tasks_from_meetings?: Task
      users?: User
      followers?: User[]
      secretaries?: User[]
      secretary_assignments?: InstitutionSecretary[]
      outgoing_links?: InstitutionLink[]
      incoming_links?: InstitutionLink[]
      predecessors?: Institution[]
      predecessor_links?: InstitutionSuccession[]
      successors?: Institution[]
      comments?: Comment[]
      root_comments?: Comment[]
      media?: Media[]
      fileable_files?: FileableFile[]
      available_files?: FileableFile[]
      tasks?: Task[]
      activities_as_subject?: Activity[]
      // counts
      types_count: number
      duties_count: number
      meetings_count: number
      cadence_starts_count: number
      cadence_duty_followers_count: number
      cadence_institution_followers_count: number
      responsibility_grants_count: number
      study_programs_count: number
      public_urls_count: number
      documents_count: number
      check_ins_count: number
      active_check_ins_count: number
      problems_count: number
      followers_count: number
      secretaries_count: number
      secretary_assignments_count: number
      outgoing_links_count: number
      incoming_links_count: number
      predecessors_count: number
      predecessor_links_count: number
      successors_count: number
      comments_count: number
      root_comments_count: number
      media_count: number
      fileable_files_count: number
      available_files_count: number
      tasks_count: number
      activities_as_subject_count: number
      // exists
      types_exists: boolean
      duties_exists: boolean
      meetings_exists: boolean
      cadence_starts_exists: boolean
      cadence_institution_exists: boolean
      cadence_duty_followers_exists: boolean
      cadence_institution_followers_exists: boolean
      responsibility_grants_exists: boolean
      study_programs_exists: boolean
      tenant_exists: boolean
      public_urls_exists: boolean
      tenants_exists: boolean
      documents_exists: boolean
      check_ins_exists: boolean
      active_check_ins_exists: boolean
      problems_exists: boolean
      followers_exists: boolean
      secretaries_exists: boolean
      secretary_assignments_exists: boolean
      outgoing_links_exists: boolean
      incoming_links_exists: boolean
      predecessors_exists: boolean
      predecessor_links_exists: boolean
      successors_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      media_exists: boolean
      fileable_files_exists: boolean
      available_files_exists: boolean
      tasks_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface PublicMeeting {
      // columns
      id: string
      title: string
      type?: MeetingType | null
      meeting_kind?: MeetingKind | null
      start_time: string
      end_time?: string | null
      created_at: string
      updated_at: string
      deleted_at?: string | null
      description?: Array<unknown> | null
      // mutators
      is_joint: unknown
      is_public: unknown
      outcome_summary: Array<unknown>
      type_label: unknown
      type_slug: unknown
      completion_status: unknown
      requires_student_perspective: boolean
      has_calendar_event: unknown
      has_protocol: boolean
      has_report: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      institutions?: Institution[]
      agenda_items?: AgendaItem[]
      calendar_event?: Calendar
      documents?: Document[]
      users?: User
      tenants?: Tenant
      comments?: Comment[]
      root_comments?: Comment[]
      fileable_files?: FileableFile[]
      available_files?: FileableFile[]
      tasks?: Task[]
      activities_as_subject?: Activity[]
      // counts
      institutions_count: number
      agenda_items_count: number
      documents_count: number
      comments_count: number
      root_comments_count: number
      fileable_files_count: number
      available_files_count: number
      tasks_count: number
      activities_as_subject_count: number
      // exists
      institutions_exists: boolean
      agenda_items_exists: boolean
      calendar_event_exists: boolean
      documents_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      fileable_files_exists: boolean
      available_files_exists: boolean
      tasks_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface PublicNews {
      // columns
      id: number
      title: string
      permalink?: string | null
      short: string
      lang: string
      other_lang_id?: number | null
      content_id: number
      important: boolean
      tenant_id: number
      publish_time?: string | null
      main_points?: string | null
      highlights?: Array<unknown> | null
      show_breadcrumbs: boolean
      read_more?: string | null
      draft?: boolean | null
      created_at: string
      updated_at: string
      last_edited_at?: string | null
      deleted_at?: string | null
      // relations
      user?: User
      tenant?: Tenant
      other_language_news?: News
      tags?: Tag[]
      content?: Content
      public_urls?: PublicUrl[]
      media?: Media[]
      activities_as_subject?: Activity[]
      // counts
      tags_count: number
      public_urls_count: number
      media_count: number
      activities_as_subject_count: number
      // exists
      user_exists: boolean
      tenant_exists: boolean
      other_language_news_exists: boolean
      tags_exists: boolean
      content_exists: boolean
      public_urls_exists: boolean
      media_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface PublicPage {
      // columns
      id: number
      title: string
      permalink?: string | null
      lang: string
      other_lang_id?: number | null
      content_id: number
      parent_id?: number | null
      sort_order: number
      is_active: boolean
      highlights?: Array<unknown> | null
      show_table_of_contents: boolean
      show_title: boolean
      show_breadcrumbs: boolean
      meta_description?: string | null
      tenant_id: number
      created_at: string
      updated_at: string
      last_edited_at?: string | null
      deleted_at?: string | null
      // relations
      tenant?: Tenant
      other_language_page?: Page
      parent?: Page
      children?: Page[]
      tags?: Tag[]
      content?: Content
      public_urls?: PublicUrl[]
      media?: Media[]
      activities_as_subject?: Activity[]
      // counts
      children_count: number
      tags_count: number
      public_urls_count: number
      media_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      other_language_page_exists: boolean
      parent_exists: boolean
      children_exists: boolean
      tags_exists: boolean
      content_exists: boolean
      public_urls_exists: boolean
      media_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface PublicUrl {
      // columns
      id: number
      urlable_type: string
      urlable_id: string
      locale: string
      url: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      urlable?: PublicUrl
      // counts
      // exists
    }

    export interface QuickLink {
      // columns
      id: number
      link?: string | null
      text?: string | null
      icon?: string | null
      order?: number | null
      is_active: boolean
      is_important: boolean
      tenant_id: number
      lang?: string | null
      created_at: string
      updated_at: string
      deleted_at?: string | null
      // relations
      tenant?: Tenant
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Registration {
      // columns
      id: number
      user_id?: string | null
      form_id: string
      created_at: string
      updated_at: string
      // relations
      form?: Form
      field_responses?: FieldResponse[]
      // counts
      field_responses_count: number
      // exists
      form_exists: boolean
      field_responses_exists: boolean
    }

    export interface Reservation {
      // columns
      id: string
      name: string
      description?: string | null
      start_time: string
      end_time: string
      completed_at?: string | null
      created_at: string
      updated_at: string
      // mutators
      is_completed: unknown
      // relations
      booking_items?: ReservationResource[]
      resources?: Resource[]
      users?: User[]
      resource_tenants?: Tenant
      reserver_tenants?: Tenant
      comments?: Comment[]
      root_comments?: Comment[]
      tasks?: Task[]
      activities_as_subject?: Activity[]
      // counts
      booking_items_count: number
      resources_count: number
      users_count: number
      comments_count: number
      root_comments_count: number
      tasks_count: number
      activities_as_subject_count: number
      // exists
      booking_items_exists: boolean
      resources_exists: boolean
      users_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      tasks_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface ReservationDraft {
      // columns
      id: number
      user_id: string
      name?: string | null
      description?: string | null
      start_time?: string | null
      end_time?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      user?: User
      items?: ReservationDraftItem[]
      // counts
      items_count: number
      // exists
      user_exists: boolean
      items_exists: boolean
    }

    export interface ReservationDraftItem {
      // columns
      id: number
      reservation_draft_id: number
      resource_id: string
      quantity: number
      created_at?: string | null
      updated_at?: string | null
      // relations
      draft?: ReservationDraft
      resource?: Resource
      // counts
      // exists
      draft_exists: boolean
      resource_exists: boolean
    }

    export interface ReservationResource {
      // columns
      id: number
      reservation_id: string
      resource_id: string
      start_time?: string | null
      end_time?: string | null
      quantity: number
      state: unknown
      returned_at?: string | null
      created_at: string
      updated_at: string
      // mutators
      approvable: boolean
      state_properties: unknown
      // relations
      reservation?: Reservation
      resource?: Resource
      users?: User[]
      approvals?: Approval[]
      comments?: Comment[]
      root_comments?: Comment[]
      activities_as_subject?: Activity[]
      // counts
      users_count: number
      approvals_count: number
      comments_count: number
      root_comments_count: number
      activities_as_subject_count: number
      // exists
      reservation_exists: boolean
      resource_exists: boolean
      users_exists: boolean
      approvals_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface ReservationUser {
      // columns
      reservation_id: string
      user_id: string
      created_at: string
      updated_at: string
    }

    export interface Resource {
      // columns
      id: string
      identifier?: string | null
      name: Array<unknown>
      description?: Array<unknown> | null
      resource_category_id?: number | null
      location?: string | null
      capacity: number
      tenant_id: number
      is_reservable: boolean
      created_at: string
      updated_at: string
      deleted_at?: string | null
      archived_at?: string | null
      // mutators
      force_delete_blocked_reason: string
      is_archived: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      reservations?: Reservation[]
      active_reservations?: Reservation[]
      tenant?: Tenant
      category?: ResourceCategory
      media?: Media[]
      activities_as_subject?: Activity[]
      // counts
      reservations_count: number
      active_reservations_count: number
      media_count: number
      activities_as_subject_count: number
      // exists
      reservations_exists: boolean
      active_reservations_exists: boolean
      tenant_exists: boolean
      category_exists: boolean
      media_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface ResourceCategory {
      // columns
      id: number
      name: Array<unknown>
      description?: Array<unknown> | null
      icon?: string | null
      created_at: string
      updated_at: string
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      resources?: Resource[]
      tenant?: Tenant
      tenants?: Tenant
      activities_as_subject?: Activity[]
      // counts
      resources_count: number
      activities_as_subject_count: number
      // exists
      resources_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface ResponsibilityExemption {
      // columns
      id: string
      duty_id: string
      role_id: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      duty?: Duty
      role?: Role
      // counts
      // exists
      duty_exists: boolean
      role_exists: boolean
    }

    export interface ResponsibilityGrant {
      // columns
      id: string
      role_id: string
      grantee_type: string
      grantee_id: string
      scope_type?: string | null
      scope_id?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      role?: Role
      grantee?: ResponsibilityGrant
      scope?: ResponsibilityGrant
      // counts
      // exists
      role_exists: boolean
    }

    export interface Role {
      // columns
      id: string
      name: string
      title?: Array<unknown> | null
      description?: Array<unknown> | null
      purpose?: ResponsibilityPurpose | null
      guard_name: string
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      grants?: ResponsibilityGrant[]
      duties?: Duty[]
      users_through_duties?: User
      current_users_through_duties?: User
      attachable_types?: DutyType[]
      types?: DutyType[]
      activities_as_subject?: Activity[]
      permissions?: Permission[]
      users?: User[]
      // counts
      grants_count: number
      duties_count: number
      attachable_types_count: number
      types_count: number
      activities_as_subject_count: number
      permissions_count: number
      users_count: number
      // exists
      grants_exists: boolean
      duties_exists: boolean
      attachable_types_exists: boolean
      types_exists: boolean
      activities_as_subject_exists: boolean
      permissions_exists: boolean
      users_exists: boolean
    }

    export interface SeasonUnlock {
      // columns
      id: string
      year: number
      user_id: string
      tier: string
      tenant_id?: number | null
      unlocked_at: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      user?: User
      tenant?: Tenant
      // counts
      // exists
      user_exists: boolean
      tenant_exists: boolean
    }

    export interface SharepointFolder {
      // columns
      drive_item_id: string
      parent_id?: string | null
      name: string
      created_at?: string | null
      updated_at?: string | null
    }

    export interface Step {
      // columns
      id: string
      goal_id?: string | null
      problem_id?: string | null
      title: Array<unknown>
      description?: Array<unknown> | null
      happened_on: string
      agenda_item_id?: string | null
      document_id?: number | null
      url?: string | null
      created_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      goal?: Goal
      problem?: Problem
      created_by?: User
      performers?: User[]
      agenda_item?: AgendaItem
      document?: Document
      activities_as_subject?: Activity[]
      // counts
      performers_count: number
      activities_as_subject_count: number
      // exists
      goal_exists: boolean
      problem_exists: boolean
      created_by_exists: boolean
      performers_exists: boolean
      agenda_item_exists: boolean
      document_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface StudyProgram {
      // columns
      id: string
      name: Array<unknown>
      degree: string
      tenant_id: number
      created_at: string
      updated_at: string
      deleted_at?: string | null
      languages?: string[] | null
      state_code?: string | null
      archived_at?: string | null
      // mutators
      force_delete_blocked_reason: string
      is_archived: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      tenant?: Tenant
      dutiables?: Dutiable[]
      institutions?: Institution[]
      activities_as_subject?: Activity[]
      // counts
      dutiables_count: number
      institutions_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      dutiables_exists: boolean
      institutions_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface StudySet {
      // columns
      id: string
      name: Array<unknown>
      description?: Array<unknown> | null
      order: number
      is_visible: boolean
      tenant_id: number
      created_at: string
      updated_at: string
      deleted_at?: string | null
      // mutators
      total_credits: unknown
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      tenant?: Tenant
      courses?: StudySetCourse[]
      reviews?: LecturerReview[]
      activities_as_subject?: Activity[]
      // counts
      courses_count: number
      reviews_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      courses_exists: boolean
      reviews_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface StudySetCourse {
      // columns
      id: string
      study_set_id: string
      name: Array<unknown>
      order: number
      semester: string
      credits: number
      is_visible: boolean
      created_at: string
      updated_at: string
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      study_set?: StudySet
      reviews?: LecturerReview[]
      activities_as_subject?: Activity[]
      // counts
      reviews_count: number
      activities_as_subject_count: number
      // exists
      study_set_exists: boolean
      reviews_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface SupportRequest {
      // columns
      id: string
      created_by?: string | null
      assigned_to?: string | null
      support_service_id: number
      support_request_type_id: number
      support_request_area_id: number
      reporter_name?: string | null
      reporter_email?: string | null
      visibility: SupportRequestVisibility
      status: SupportRequestStatus
      title: string
      description: string
      context_url?: string | null
      context?: Array<unknown> | null
      selected_text?: string | null
      locale: string
      resolved_at?: string | null
      created_at?: string | null
      updated_at?: string | null
      deleted_at?: string | null
      // relations
      creator?: User
      assigned_to?: User
      service?: SupportService
      type?: SupportRequestType
      area?: SupportRequestArea
      roles?: Role[]
      involved_users?: User[]
      comments?: Comment[]
      root_comments?: Comment[]
      media?: Media[]
      activities_as_subject?: Activity[]
      // counts
      roles_count: number
      involved_users_count: number
      comments_count: number
      root_comments_count: number
      media_count: number
      activities_as_subject_count: number
      // exists
      creator_exists: boolean
      assigned_to_exists: boolean
      service_exists: boolean
      type_exists: boolean
      area_exists: boolean
      roles_exists: boolean
      involved_users_exists: boolean
      comments_exists: boolean
      root_comments_exists: boolean
      media_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface SupportRequestArea {
      // columns
      id: number
      support_service_id: number
      name: Array<unknown>
      slug: string
      is_active: boolean
      sort_order: number
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      service?: SupportService
      requests?: SupportRequest[]
      activities_as_subject?: Activity[]
      // counts
      requests_count: number
      activities_as_subject_count: number
      // exists
      service_exists: boolean
      requests_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface SupportRequestType {
      // columns
      id: number
      name: Array<unknown>
      slug: string
      is_active: boolean
      sort_order: number
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      requests?: SupportRequest[]
      activities_as_subject?: Activity[]
      // counts
      requests_count: number
      activities_as_subject_count: number
      // exists
      requests_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface SupportService {
      // columns
      id: number
      name: Array<unknown>
      slug: string
      is_active: boolean
      sort_order: number
      created_at?: string | null
      updated_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      areas?: SupportRequestArea[]
      activities_as_subject?: Activity[]
      // counts
      areas_count: number
      activities_as_subject_count: number
      // exists
      areas_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Tag {
      // columns
      id: number
      alias: string
      is_topic: boolean
      sort_order: number
      created_at: string
      updated_at: string
      name?: Array<unknown> | null
      description?: Array<unknown> | null
      deleted_at?: string | null
      // mutators
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      news?: News[]
      pages?: Page[]
      calendars?: Calendar[]
      activities_as_subject?: Activity[]
      // counts
      news_count: number
      pages_count: number
      calendars_count: number
      activities_as_subject_count: number
      // exists
      news_exists: boolean
      pages_exists: boolean
      calendars_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface Taggable {
      // columns
      id: number
      tag_id: number
      taggable_type: string
      taggable_id: number
      created_at?: string | null
      updated_at?: string | null
      // relations
      tag?: Tag
      taggable?: Taggable
      // counts
      // exists
      tag_exists: boolean
    }

    export interface Task {
      // columns
      id: string
      name: string
      description?: string | null
      action_type?: ActionType | null
      metadata?: Array<unknown> | null
      due_date?: string | null
      taskable_type: string
      taskable_id: string
      completed_at?: string | null
      cancelled_at?: string | null
      created_at: string
      updated_at: string
      // mutators
      icon: unknown
      color: unknown
      // relations
      taskable?: Task
      users?: User[]
      tenants?: Tenant
      // counts
      users_count: number
      // exists
      users_exists: boolean
    }

    export interface Tenant {
      // columns
      id: number
      type?: TenantType | null
      fullname: string
      shortname: string
      alias: string
      phone?: string | null
      email?: string | null
      address?: string | null
      shortname_vu?: string | null
      primary_institution_id?: string | null
      goals_enabled: boolean
      created_at?: string | null
      updated_at?: string | null
      // relations
      banners?: Banner[]
      calendar?: Calendar[]
      duties?: Duty[]
      institutions?: Institution[]
      news?: News[]
      pages?: Page[]
      quick_links?: QuickLink[]
      resources?: Resource[]
      study_sets?: StudySet[]
      users?: User
      reservations?: Reservation
      primary_institution?: Institution
      homepage_contents?: TenantHomepageContent[]
      activities_as_subject?: Activity[]
      // counts
      banners_count: number
      calendar_count: number
      duties_count: number
      institutions_count: number
      news_count: number
      pages_count: number
      quick_links_count: number
      resources_count: number
      study_sets_count: number
      homepage_contents_count: number
      activities_as_subject_count: number
      // exists
      banners_exists: boolean
      calendar_exists: boolean
      duties_exists: boolean
      institutions_exists: boolean
      news_exists: boolean
      pages_exists: boolean
      quick_links_exists: boolean
      resources_exists: boolean
      study_sets_exists: boolean
      primary_institution_exists: boolean
      homepage_contents_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface TenantHomepageContent {
      // columns
      id: number
      tenant_id: number
      content_id: number
      locale: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      content?: Content
      tenant?: Tenant
      // counts
      // exists
      content_exists: boolean
      tenant_exists: boolean
    }

    export interface Training {
      // columns
      id: string
      title: Array<unknown>
      description?: Array<unknown> | null
      date: string
      links?: Array<unknown> | null
      tenant_id?: number | null
      created_by?: string | null
      created_at?: string | null
      updated_at?: string | null
      // mutators
      has_protocol: boolean
      has_report: boolean
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      tenant?: Tenant
      fileable_files?: FileableFile[]
      available_files?: FileableFile[]
      activities_as_subject?: Activity[]
      // counts
      fileable_files_count: number
      available_files_count: number
      activities_as_subject_count: number
      // exists
      tenant_exists: boolean
      fileable_files_exists: boolean
      available_files_exists: boolean
      activities_as_subject_exists: boolean
    }

    export interface TreeOrnament {
      // columns
      id: string
      year: number
      user_id: string
      kind: string
      color?: string | null
      second_color?: string | null
      finish: string
      cord: string
      border: string
      string_length: number
      x: number
      y: number
      greeting?: string | null
      greeting_hidden_at?: string | null
      hung_at: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      user?: User
      hearts?: TreeOrnamentHeart[]
      // counts
      hearts_count: number
      // exists
      user_exists: boolean
      hearts_exists: boolean
    }

    export interface TreeOrnamentHeart {
      // columns
      id: string
      tree_ornament_id: string
      user_id: string
      created_at?: string | null
      updated_at?: string | null
      // relations
      tree_ornament?: TreeOrnament
      user?: User
      // counts
      // exists
      tree_ornament_exists: boolean
      user_exists: boolean
    }

    export interface User {
      // columns
      id: string
      email?: string | null
      phone?: string | null
      facebook_url?: string | null
      name: string
      pronouns?: Array<unknown> | null
      show_pronouns: boolean
      password?: string | null
      is_active: boolean
      email_verified_at?: string | null
      remember_token?: string | null
      last_action?: string | null
      tutorial_progress?: Array<unknown> | null
      notification_preferences?: Array<unknown> | null
      ui_preferences?: Array<unknown> | null
      microsoft_token?: string | null
      updated_at: string
      created_at: string
      profile_photo_path?: string | null
      profile_photo_focal_point?: string | null
      deleted_at?: string | null
      profile_photo_media_id?: number | null
      // mutators
      has_password: unknown
      force_delete_blocked_reason: string
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      duties?: Duty[]
      previous_duties?: Duty[]
      microsoft_identities?: UserMicrosoftIdentity[]
      current_duties?: Duty[]
      current_or_upcoming_duties?: Duty[]
      upcoming_duties?: Duty[]
      profile_photo_media?: Media
      dutiables?: Dutiable[]
      tenants?: Tenant
      current_or_upcoming_tenants?: Tenant
      tasks?: Task[]
      institutions?: Institution
      secretaried_institutions?: Institution[]
      followed_institutions?: Institution[]
      reservations?: Reservation[]
      reservation_draft?: ReservationDraft
      authored_comments?: Comment[]
      institution_check_ins?: InstitutionCheckIn[]
      created_problems?: Problem[]
      learning_progress?: LearningProgress[]
      media?: Media[]
      push_subscriptions?: PushSubscription[]
      roles?: Role[]
      teams?: Permission[]
      permissions?: Permission[]
      activities_as_subject?: Activity[]
      notifications?: DatabaseNotification[]
      // counts
      duties_count: number
      previous_duties_count: number
      microsoft_identities_count: number
      current_duties_count: number
      current_or_upcoming_duties_count: number
      upcoming_duties_count: number
      dutiables_count: number
      tasks_count: number
      secretaried_institutions_count: number
      followed_institutions_count: number
      reservations_count: number
      authored_comments_count: number
      institution_check_ins_count: number
      created_problems_count: number
      learning_progress_count: number
      media_count: number
      push_subscriptions_count: number
      roles_count: number
      teams_count: number
      permissions_count: number
      activities_as_subject_count: number
      notifications_count: number
      // exists
      duties_exists: boolean
      previous_duties_exists: boolean
      microsoft_identities_exists: boolean
      current_duties_exists: boolean
      current_or_upcoming_duties_exists: boolean
      upcoming_duties_exists: boolean
      profile_photo_media_exists: boolean
      dutiables_exists: boolean
      tasks_exists: boolean
      secretaried_institutions_exists: boolean
      followed_institutions_exists: boolean
      reservations_exists: boolean
      reservation_draft_exists: boolean
      authored_comments_exists: boolean
      institution_check_ins_exists: boolean
      created_problems_exists: boolean
      learning_progress_exists: boolean
      media_exists: boolean
      push_subscriptions_exists: boolean
      roles_exists: boolean
      teams_exists: boolean
      permissions_exists: boolean
      activities_as_subject_exists: boolean
      notifications_exists: boolean
    }

    export interface UserMicrosoftIdentity {
      // columns
      id: number
      user_id: string
      microsoft_tenant_id: string
      microsoft_object_id: string
      principal_name: string
      last_login_at?: string | null
      created_at?: string | null
      updated_at?: string | null
      // relations
      user?: User
      // counts
      // exists
      user_exists: boolean
    }

    export interface Vote {
      // columns
      id: string
      agenda_item_id: string
      is_main: boolean
      is_consensus: boolean
      student_vote?: string | null
      decision?: string | null
      student_benefit?: string | null
      order: number
      created_at?: string | null
      updated_at?: string | null
      title?: Array<unknown> | null
      note?: Array<unknown> | null
      // mutators
      vote_matches: unknown
      vote_alignment_status: unknown
      decision_label: unknown
      student_vote_label: unknown
      student_benefit_label: unknown
      translatable_columns_from: Array<unknown>
      translations: unknown
      // relations
      agenda_item?: AgendaItem
      activities_as_subject?: Activity[]
      // counts
      activities_as_subject_count: number
      // exists
      agenda_item_exists: boolean
      activities_as_subject_exists: boolean
    }

    const AgendaItemType = {
      Voting: 'voting',
      Informational: 'informational',
      Deferred: 'deferred',
      Break: 'break',
      Withdrawn: 'withdrawn',
    } as const;

    export type AgendaItemType = typeof AgendaItemType[keyof typeof AgendaItemType]

    const AgendaItemTemplate = {
      StaffEvaluation: 'staff_evaluation',
    } as const;

    export type AgendaItemTemplate = typeof AgendaItemTemplate[keyof typeof AgendaItemTemplate]

    const ApprovalDecision = {
      Approved: 'approved',
      Rejected: 'rejected',
      Cancelled: 'cancelled',
    } as const;

    export type ApprovalDecision = typeof ApprovalDecision[keyof typeof ApprovalDecision]

    const CalendarHeroStyleEnum = {
      CARD: 'card',
      SPLIT: 'split',
      MINIMAL: 'minimal',
    } as const;

    export type CalendarHeroStyleEnum = typeof CalendarHeroStyleEnum[keyof typeof CalendarHeroStyleEnum]

    const CommentKind = {
      Comment: 'comment',
      Poll: 'poll',
      Topic: 'topic',
    } as const;

    export type CommentKind = typeof CommentKind[keyof typeof CommentKind]

    const DocumentStatus = {
      Pending: 'pending',
      Published: 'published',
      Hidden: 'hidden',
    } as const;

    export type DocumentStatus = typeof DocumentStatus[keyof typeof DocumentStatus]

    const DocumentContentStatus = {
      Extracted: 'extracted',
      NoText: 'no_text',
      Unsupported: 'unsupported',
      TooLarge: 'too_large',
      Failed: 'failed',
    } as const;

    export type DocumentContentStatus = typeof DocumentContentStatus[keyof typeof DocumentContentStatus]

    const FormOptionSource = {
      Tenant: 'tenant',
      Institution: 'institution',
    } as const;

    export type FormOptionSource = typeof FormOptionSource[keyof typeof FormOptionSource]

    const GoalStatus = {
      Planned: 'planned',
      InProgress: 'in_progress',
      Achieved: 'achieved',
      NotAchieved: 'not_achieved',
      Dropped: 'dropped',
    } as const;

    export type GoalStatus = typeof GoalStatus[keyof typeof GoalStatus]

    const InstitutionActivityAnswer = {
      Met: 'met',
      NotMet: 'not_met',
      NotMine: 'not_mine',
      Complete: 'complete',
    } as const;

    export type InstitutionActivityAnswer = typeof InstitutionActivityAnswer[keyof typeof InstitutionActivityAnswer]

    const InstitutionActivityCampaign = {
      ActivityConfirmation: 'activity_confirmation',
      MissingMeetings: 'missing_meetings',
    } as const;

    export type InstitutionActivityCampaign = typeof InstitutionActivityCampaign[keyof typeof InstitutionActivityCampaign]

    const InstitutionRelationKind = {
      Advisory: 'advisory',
      ApprovesComposition: 'approves_composition',
      ForwardsIssues: 'forwards_issues',
      Oversees: 'oversees',
      Cooperates: 'cooperates',
      Related: 'related',
    } as const;

    export type InstitutionRelationKind = typeof InstitutionRelationKind[keyof typeof InstitutionRelationKind]

    const InstitutionTypeLinkScope = {
      SameTenant: 'same_tenant',
      MainToUnits: 'main_to_units',
      AllTenants: 'all_tenants',
    } as const;

    export type InstitutionTypeLinkScope = typeof InstitutionTypeLinkScope[keyof typeof InstitutionTypeLinkScope]

    const KnowledgeItemKind = {
      Term: 'term',
      Material: 'material',
    } as const;

    export type KnowledgeItemKind = typeof KnowledgeItemKind[keyof typeof KnowledgeItemKind]

    const LearningAudienceType = {
      Everyone: 'everyone',
      DutyType: 'duty_type',
      InstitutionType: 'institution_type',
      Responsibility: 'responsibility',
      Duty: 'duty',
      Institution: 'institution',
      Purpose: 'purpose',
    } as const;

    export type LearningAudienceType = typeof LearningAudienceType[keyof typeof LearningAudienceType]

    const LearningImportance = {
      Essential: 'essential',
      Recommended: 'recommended',
      Optional: 'optional',
    } as const;

    export type LearningImportance = typeof LearningImportance[keyof typeof LearningImportance]

    const LearningStage = {
      BeforeStart: 'before_start',
      FirstMonths: 'first_months',
      WholeTerm: 'whole_term',
      TermEnd: 'term_end',
    } as const;

    export type LearningStage = typeof LearningStage[keyof typeof LearningStage]

    const LearningProgressStatus = {
      Done: 'done',
      Skipped: 'skipped',
    } as const;

    export type LearningProgressStatus = typeof LearningProgressStatus[keyof typeof LearningProgressStatus]

    const LearningStepKind = {
      Action: 'action',
      MeetingPrep: 'meeting_prep',
    } as const;

    export type LearningStepKind = typeof LearningStepKind[keyof typeof LearningStepKind]

    const LearningStepArea = {
      Platform: 'platform',
      Representation: 'representation',
    } as const;

    export type LearningStepArea = typeof LearningStepArea[keyof typeof LearningStepArea]

    const MailingListMode = {
      Unmanaged: 'unmanaged',
      Managed: 'managed',
    } as const;

    export type MailingListMode = typeof MailingListMode[keyof typeof MailingListMode]

    const MailingListSyncStatus = {
      Synced: 'synced',
      NeedsReview: 'needs_review',
      Failed: 'failed',
    } as const;

    export type MailingListSyncStatus = typeof MailingListSyncStatus[keyof typeof MailingListSyncStatus]

    const MailingListSourceType = {
      Duty: 'duty',
      DutyType: 'duty_type',
      Institution: 'institution',
      InstitutionType: 'institution_type',
      Responsibility: 'responsibility',
      MailingList: 'mailing_list',
      Email: 'email',
    } as const;

    export type MailingListSourceType = typeof MailingListSourceType[keyof typeof MailingListSourceType]

    const MailingListAddressMode = {
      Holder: 'holder',
      DutyMailbox: 'duty_mailbox',
    } as const;

    export type MailingListAddressMode = typeof MailingListAddressMode[keyof typeof MailingListAddressMode]

    const MeetingType = {
      InPerson: 'in-person',
      Remote: 'remote',
      Email: 'email',
    } as const;

    export type MeetingType = typeof MeetingType[keyof typeof MeetingType]

    const MeetingKind = {
      Sitting: 'sitting',
      Assembly: 'assembly',
      Meeting: 'meeting',
      Conference: 'conference',
    } as const;

    export type MeetingKind = typeof MeetingKind[keyof typeof MeetingKind]

    const ResponsibilityPurpose = {
      StudentRepresentation: 'student_representation',
      StudentRepCoordination: 'student_rep_coordination',
      MemberRegistration: 'member_registration',
      ReservationHandling: 'reservation_handling',
    } as const;

    export type ResponsibilityPurpose = typeof ResponsibilityPurpose[keyof typeof ResponsibilityPurpose]

    const SupportRequestVisibility = {
      Private: 'private',
      Roles: 'roles',
      Public: 'public',
    } as const;

    export type SupportRequestVisibility = typeof SupportRequestVisibility[keyof typeof SupportRequestVisibility]

    const SupportRequestStatus = {
      New: 'new',
      Reviewing: 'reviewing',
      Planned: 'planned',
      InProgress: 'in_progress',
      Done: 'done',
      Declined: 'declined',
    } as const;

    export type SupportRequestStatus = typeof SupportRequestStatus[keyof typeof SupportRequestStatus]

    const ActionType = {
      Manual: 'manual',
      Approval: 'approval',
      Pickup: 'pickup',
      Return: 'return',
      AgendaCreation: 'agenda_creation',
      AgendaCompletion: 'agenda_completion',
      PeriodicityGap: 'periodicity_gap',
    } as const;

    export type ActionType = typeof ActionType[keyof typeof ActionType]

    const TenantType = {
      Pagrindinis: 'pagrindinis',
      Padalinys: 'padalinys',
      Pkp: 'pkp',
    } as const;

    export type TenantType = typeof TenantType[keyof typeof TenantType]

  }
}

