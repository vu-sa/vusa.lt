CREATE TABLE IF NOT EXISTS "migrations"(
  "id" integer primary key autoincrement not null,
  "migration" varchar not null,
  "batch" integer not null
);
CREATE TABLE IF NOT EXISTS "settings"(
  "id" integer primary key autoincrement not null,
  "group" varchar not null,
  "name" varchar not null,
  "locked" tinyint(1) not null default '0',
  "payload" text not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "settings_group_name_unique" on "settings"(
  "group",
  "name"
);
CREATE TABLE IF NOT EXISTS "activity_log"(
  "id" integer primary key autoincrement not null,
  "log_name" varchar,
  "description" text not null,
  "subject_type" varchar,
  "event" varchar,
  "subject_id" varchar,
  "causer_type" varchar,
  "causer_id" varchar,
  "properties" text,
  "created_at" datetime,
  "updated_at" datetime,
  "attribute_changes" text,
  "root_subject_type" varchar,
  "root_subject_id" varchar
);
CREATE INDEX "causer" on "activity_log"("causer_type", "causer_id");
CREATE INDEX "subject" on "activity_log"("subject_type", "subject_id");
CREATE INDEX "activity_log_log_name_index" on "activity_log"("log_name");
CREATE TABLE IF NOT EXISTS "failed_jobs"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "connection" text not null,
  "queue" text not null,
  "payload" text not null,
  "exception" text not null,
  "failed_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs"("uuid");
CREATE TABLE IF NOT EXISTS "jobs"(
  "id" integer primary key autoincrement not null,
  "queue" varchar not null,
  "payload" text not null,
  "attempts" integer not null,
  "reserved_at" integer,
  "available_at" integer not null,
  "created_at" integer not null
);
CREATE INDEX "jobs_queue_index" on "jobs"("queue");
CREATE TABLE IF NOT EXISTS "meetings"(
  "id" varchar not null,
  "title" varchar not null,
  "start_time" datetime not null,
  "end_time" datetime,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  "deleted_at" datetime,
  "type" varchar,
  "description" text,
  "meeting_kind" varchar,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "notifications"(
  "id" varchar not null,
  "type" varchar not null,
  "notifiable_type" varchar not null,
  "notifiable_id" varchar not null,
  "data" text not null,
  "read_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  primary key("id")
);
CREATE INDEX "notifications_notifiable_type_notifiable_id_index" on "notifications"(
  "notifiable_type",
  "notifiable_id"
);
CREATE TABLE IF NOT EXISTS "permissions"(
  "id" varchar not null,
  "name" varchar not null,
  "guard_name" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  primary key("id")
);
CREATE UNIQUE INDEX "permissions_name_guard_name_unique" on "permissions"(
  "name",
  "guard_name"
);
CREATE TABLE IF NOT EXISTS "roles"(
  "id" varchar not null,
  "name" varchar not null,
  "guard_name" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  "title" text,
  "description" text,
  "purpose" varchar,
  primary key("id")
);
CREATE UNIQUE INDEX "roles_name_guard_name_unique" on "roles"(
  "name",
  "guard_name"
);
CREATE TABLE IF NOT EXISTS "telescope_entries"(
  "sequence" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "batch_id" varchar not null,
  "family_hash" varchar,
  "should_display_on_index" tinyint(1) not null default '1',
  "type" varchar not null,
  "content" text not null,
  "created_at" datetime
);
CREATE INDEX "telescope_entries_type_should_display_on_index_index" on "telescope_entries"(
  "type",
  "should_display_on_index"
);
CREATE UNIQUE INDEX "telescope_entries_uuid_unique" on "telescope_entries"(
  "uuid"
);
CREATE INDEX "telescope_entries_batch_id_index" on "telescope_entries"(
  "batch_id"
);
CREATE INDEX "telescope_entries_family_hash_index" on "telescope_entries"(
  "family_hash"
);
CREATE INDEX "telescope_entries_created_at_index" on "telescope_entries"(
  "created_at"
);
CREATE TABLE IF NOT EXISTS "telescope_entries_tags"(
  "entry_uuid" varchar not null,
  "tag" varchar not null
);
CREATE INDEX "telescope_entries_tags_entry_uuid_tag_index" on "telescope_entries_tags"(
  "entry_uuid",
  "tag"
);
CREATE INDEX "telescope_entries_tags_tag_index" on "telescope_entries_tags"(
  "tag"
);
CREATE TABLE IF NOT EXISTS "telescope_monitoring"("tag" varchar not null);
CREATE TABLE IF NOT EXISTS "websockets_statistics_entries"(
  "id" integer primary key autoincrement not null,
  "app_id" varchar not null,
  "peak_connection_count" integer not null,
  "websocket_message_count" integer not null,
  "api_message_count" integer not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE TABLE IF NOT EXISTS "institution_meeting"(
  "institution_id" varchar not null,
  "meeting_id" varchar not null,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  foreign key("meeting_id") references "meetings"("id"),
  foreign key("institution_id") references "institutions"("id"),
  primary key("institution_id", "meeting_id")
);
CREATE INDEX "institution_meeting_meeting_id_foreign" on "institution_meeting"(
  "meeting_id"
);
CREATE TABLE IF NOT EXISTS "institutions"(
  "id" varchar not null,
  "alias" varchar not null,
  "tenant_id" integer,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "deleted_at" datetime,
  "name" text,
  "short_name" text,
  "description" text,
  "address" text,
  "phone" varchar,
  "email" varchar,
  "website" varchar,
  "logo_url" varchar,
  "facebook_url" varchar,
  "instagram_url" varchar,
  "is_active" tinyint(1) not null default '1',
  "meeting_periodicity_days" integer,
  "working_hours" text,
  foreign key("tenant_id") references "tenants"("id"),
  primary key("id")
);
CREATE INDEX "duties_institutions_padalinys_id_foreign" on "institutions"(
  "tenant_id"
);
CREATE TABLE IF NOT EXISTS "model_has_permissions"(
  "permission_id" varchar not null,
  "model_type" varchar not null,
  "model_id" varchar not null,
  foreign key("permission_id") references "permissions"("id") on delete CASCADE,
  primary key("permission_id", "model_id", "model_type")
);
CREATE INDEX "model_has_permissions_model_id_model_type_index" on "model_has_permissions"(
  "model_id",
  "model_type"
);
CREATE TABLE IF NOT EXISTS "model_has_roles"(
  "role_id" varchar not null,
  "model_type" varchar not null,
  "model_id" varchar not null,
  foreign key("role_id") references "roles"("id") on delete CASCADE,
  primary key("role_id", "model_id", "model_type")
);
CREATE INDEX "model_has_roles_model_id_model_type_index" on "model_has_roles"(
  "model_id",
  "model_type"
);
CREATE TABLE IF NOT EXISTS "role_has_permissions"(
  "permission_id" varchar not null,
  "role_id" varchar not null,
  foreign key("role_id") references "roles"("id") on delete CASCADE,
  foreign key("permission_id") references "permissions"("id") on delete CASCADE,
  primary key("permission_id", "role_id")
);
CREATE INDEX "role_has_permissions_permission_id_foreign" on "role_has_permissions"(
  "permission_id"
);
CREATE INDEX "role_has_permissions_role_id_foreign" on "role_has_permissions"(
  "role_id"
);
CREATE TABLE IF NOT EXISTS "task_user"(
  "id" integer primary key autoincrement not null,
  "task_id" varchar not null,
  "user_id" varchar not null,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  foreign key("task_id") references "tasks"("id")
);
CREATE INDEX "task_user_task_id_foreign" on "task_user"("task_id");
CREATE INDEX "task_user_user_id_foreign" on "task_user"("user_id");
CREATE TABLE IF NOT EXISTS "reservations"(
  "id" varchar not null,
  "name" varchar not null,
  "description" text,
  "start_time" datetime not null,
  "end_time" datetime not null,
  "completed_at" datetime,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "reservation_resource"(
  "id" integer primary key autoincrement not null,
  "reservation_id" varchar not null,
  "resource_id" varchar not null,
  "start_time" datetime,
  "end_time" datetime,
  "quantity" integer not null default '1',
  "state" varchar not null default 'created',
  "returned_at" datetime,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("reservation_id") references "reservations"("id"),
  foreign key("resource_id") references "resources"("id")
);
CREATE TABLE IF NOT EXISTS "reservation_user"(
  "reservation_id" varchar not null,
  "user_id" varchar not null,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("reservation_id") references "reservations"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("reservation_id", "user_id")
);
CREATE TABLE IF NOT EXISTS "media"(
  "id" integer primary key autoincrement not null,
  "model_type" varchar not null,
  "model_id" varchar not null,
  "uuid" varchar,
  "collection_name" varchar not null,
  "name" varchar not null,
  "file_name" varchar not null,
  "mime_type" varchar,
  "disk" varchar not null,
  "conversions_disk" varchar,
  "size" integer not null,
  "manipulations" text not null,
  "custom_properties" text not null,
  "generated_conversions" text not null,
  "responsive_images" text not null,
  "order_column" integer,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE INDEX "media_model_type_model_id_index" on "media"(
  "model_type",
  "model_id"
);
CREATE INDEX "media_order_column_index" on "media"("order_column");
CREATE UNIQUE INDEX "media_uuid_unique" on "media"("uuid");
CREATE TABLE IF NOT EXISTS "contents"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS "content_parts"(
  "id" integer primary key autoincrement not null,
  "content_id" integer not null,
  "type" varchar not null,
  "json_content" text not null,
  "options" text,
  "order" integer not null default '0',
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("content_id") references "contents"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "sessions"(
  "id" varchar not null,
  "user_id" varchar,
  "ip_address" varchar,
  "user_agent" text,
  "payload" text not null,
  "last_activity" integer not null
);
CREATE UNIQUE INDEX "sessions_id_unique" on "sessions"("id");
CREATE TABLE IF NOT EXISTS "resource_categories"(
  "id" integer primary key autoincrement not null,
  "name" text not null,
  "description" text,
  "icon" varchar,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS "resources"(
  "id" varchar not null,
  "name" text not null,
  "description" text,
  "location" varchar,
  "capacity" integer not null default('1'),
  "tenant_id" integer not null,
  "is_reservable" tinyint(1) not null default('1'),
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "deleted_at" datetime,
  "resource_category_id" integer,
  "identifier" varchar,
  foreign key("tenant_id") references "tenants"("id") on delete no action on update no action,
  foreign key("resource_category_id") references "resource_categories"("id"),
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "quick_links"(
  "id" integer primary key autoincrement not null,
  "link" varchar,
  "text" text,
  "order" integer,
  "is_active" tinyint(1) not null default('1'),
  "tenant_id" integer not null,
  "lang" varchar default('lt'),
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "icon" varchar,
  "is_important" tinyint(1) not null default '0',
  "deleted_at" datetime,
  foreign key("tenant_id") references "tenants"("id") on delete no action on update no action
);
CREATE INDEX "main_page_padalinys_id_foreign" on "quick_links"("tenant_id");
CREATE TABLE IF NOT EXISTS "study_programs"(
  "id" varchar not null,
  "name" text not null,
  "degree" varchar not null,
  "tenant_id" integer not null,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  "deleted_at" datetime,
  "languages" text,
  "state_code" varchar,
  "retired_at" datetime,
  foreign key("tenant_id") references "tenants"("id"),
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "form_fields"(
  "id" integer primary key autoincrement not null,
  "form_id" varchar not null,
  "label" text not null,
  "description" text,
  "type" varchar not null,
  "subtype" varchar,
  "options" text,
  "is_required" tinyint(1) not null default '0',
  "order" integer not null default '0',
  "default_value" text,
  "placeholder" text,
  "use_model_options" tinyint(1) not null default '0',
  "options_model" varchar,
  "options_model_field" varchar,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  "option_source" varchar,
  foreign key("form_id") references "forms"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "registrations"(
  "id" integer primary key autoincrement not null,
  "user_id" varchar,
  "form_id" varchar not null,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("user_id") references "users"("id") on delete set null,
  foreign key("form_id") references "forms"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "field_responses"(
  "id" integer primary key autoincrement not null,
  "registration_id" integer not null,
  "form_field_id" integer not null,
  "response" text not null,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("registration_id") references "registrations"("id") on delete cascade,
  foreign key("form_field_id") references "form_fields"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "navigation"(
  "id" integer primary key autoincrement not null,
  "parent_id" integer not null default('0'),
  "padalinys_id" integer not null default('16'),
  "name" varchar not null,
  "lang" varchar not null default('lt'),
  "url" text not null,
  "order" integer not null,
  "is_active" tinyint(1) not null default('1'),
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "extra_attributes" text,
  "deleted_at" datetime
);
CREATE INDEX "navigation_padalinys_id_foreign" on "navigation"("padalinys_id");
CREATE TABLE IF NOT EXISTS "institution_check_ins"(
  "id" varchar not null,
  "tenant_id" integer,
  "institution_id" varchar not null,
  "user_id" varchar not null,
  "start_date" date not null,
  "end_date" date not null,
  "note" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("tenant_id") references "tenants"("id"),
  foreign key("institution_id") references "institutions"("id"),
  foreign key("user_id") references "users"("id"),
  primary key("id")
);
CREATE INDEX "institution_check_ins_institution_id_end_date_index" on "institution_check_ins"(
  "institution_id",
  "end_date"
);
CREATE INDEX "institution_check_ins_start_date_index" on "institution_check_ins"(
  "start_date"
);
CREATE TABLE IF NOT EXISTS "problem_categories"(
  "id" integer primary key autoincrement not null,
  "name" text not null,
  "slug" varchar not null,
  "description" text,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX "problem_categories_slug_unique" on "problem_categories"(
  "slug"
);
CREATE TABLE IF NOT EXISTS "problem_problem_category"(
  "problem_id" varchar not null,
  "problem_category_id" integer not null,
  foreign key("problem_id") references "problems"("id") on delete cascade,
  foreign key("problem_category_id") references "problem_categories"("id") on delete cascade,
  primary key("problem_id", "problem_category_id")
);
CREATE TABLE IF NOT EXISTS "institution_problem"(
  "institution_id" varchar not null,
  "problem_id" varchar not null,
  foreign key("institution_id") references "institutions"("id") on delete cascade,
  foreign key("problem_id") references "problems"("id") on delete cascade,
  primary key("institution_id", "problem_id")
);
CREATE INDEX "meetings_start_time_index" on "meetings"("start_time");
CREATE TABLE IF NOT EXISTS "fileable_files"(
  "id" varchar not null,
  "fileable_type" varchar not null,
  "fileable_id" varchar not null,
  "sharepoint_id" varchar not null,
  "sharepoint_path" text,
  "name" varchar not null,
  "file_type" varchar,
  "mime_type" varchar,
  "size_bytes" integer,
  "file_date" datetime,
  "description" text,
  "public_link" varchar,
  "public_link_expires_at" datetime,
  "last_synced_at" datetime,
  "deleted_externally_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "public_link_permission_id" varchar,
  primary key("id")
);
CREATE INDEX "fileable_files_fileable_type_fileable_id_index" on "fileable_files"(
  "fileable_type",
  "fileable_id"
);
CREATE INDEX "fileable_files_sharepoint_id_index" on "fileable_files"(
  "sharepoint_id"
);
CREATE INDEX "fileable_files_file_type_index" on "fileable_files"("file_type");
CREATE INDEX "fileable_files_deleted_externally_at_index" on "fileable_files"(
  "deleted_externally_at"
);
CREATE TABLE IF NOT EXISTS "notification_digest_queue"(
  "id" integer primary key autoincrement not null,
  "user_id" varchar not null,
  "notification_class" varchar not null,
  "category" varchar not null,
  "data" text not null,
  "created_at" datetime,
  "updated_at" datetime,
  "notification_id" varchar,
  foreign key("user_id") references "users"("id") on delete cascade
);
CREATE INDEX "notification_digest_queue_user_id_created_at_index" on "notification_digest_queue"(
  "user_id",
  "created_at"
);
CREATE TABLE IF NOT EXISTS "approval_flows"(
  "id" varchar not null,
  "name" varchar not null,
  "flowable_type" varchar,
  "flowable_id" varchar,
  "steps" text not null,
  "is_sequential" tinyint(1) not null default '1',
  "escalation_days" integer,
  "created_at" datetime,
  "updated_at" datetime,
  primary key("id")
);
CREATE INDEX "approval_flows_flowable_type_flowable_id_index" on "approval_flows"(
  "flowable_type",
  "flowable_id"
);
CREATE TABLE IF NOT EXISTS "institution_follows"(
  "id" varchar not null,
  "user_id" varchar not null,
  "institution_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade,
  foreign key("institution_id") references "institutions"("id") on delete cascade,
  primary key("id")
);
CREATE UNIQUE INDEX "institution_follows_user_id_institution_id_unique" on "institution_follows"(
  "user_id",
  "institution_id"
);
CREATE TABLE IF NOT EXISTS "tasks"(
  "id" varchar not null,
  "name" varchar not null,
  "description" text,
  "due_date" date,
  "taskable_type" varchar not null,
  "taskable_id" varchar not null,
  "completed_at" datetime,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "action_type" varchar,
  "metadata" text,
  "cancelled_at" datetime,
  primary key("id")
);
CREATE INDEX "tasks_action_type_index" on "tasks"("action_type");
CREATE INDEX "tasks_taskable_type_taskable_id_index" on "tasks"(
  "taskable_type",
  "taskable_id"
);
CREATE TABLE IF NOT EXISTS "text_box_submissions"(
  "id" varchar not null,
  "content_part_id" integer not null,
  "text" text not null,
  "user_id" varchar,
  "ip_address" varchar,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("content_part_id") references "content_parts"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete set null,
  primary key("id")
);
CREATE INDEX "text_box_submissions_content_part_id_index" on "text_box_submissions"(
  "content_part_id"
);
CREATE TABLE IF NOT EXISTS "study_sets"(
  "id" varchar not null,
  "name" text not null,
  "description" text,
  "order" integer not null default '0',
  "is_visible" tinyint(1) not null default '1',
  "tenant_id" integer not null,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  "deleted_at" datetime,
  foreign key("tenant_id") references "tenants"("id") on delete cascade,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "study_set_courses"(
  "id" varchar not null,
  "study_set_id" varchar not null,
  "name" text not null,
  "order" integer not null default '0',
  "semester" varchar not null,
  "credits" integer not null,
  "is_visible" tinyint(1) not null default '1',
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("study_set_id") references "study_sets"("id") on delete cascade,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "lecturer_reviews"(
  "id" varchar not null,
  "study_set_course_id" varchar not null,
  "lecturer" text not null,
  "comment" text not null,
  "is_visible" tinyint(1) not null default '1',
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  foreign key("study_set_course_id") references "study_set_courses"("id") on delete cascade,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "problems"(
  "id" varchar not null,
  "title" text not null,
  "description" text not null,
  "solution" text,
  "tenant_id" integer not null,
  "created_by" varchar not null,
  "responsible_user_id" varchar,
  "occurred_at" date not null,
  "resolved_at" date,
  "status" varchar not null default('open'),
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "deleted_at" datetime,
  "steps_taken" text,
  foreign key("responsible_user_id") references "users"("id") on delete set null on update no action,
  foreign key("created_by") references "users"("id") on delete cascade on update no action,
  foreign key("tenant_id") references "tenants"("id") on delete cascade on update no action,
  primary key("id")
);
CREATE INDEX "problems_status_index" on "problems"("status");
CREATE TABLE IF NOT EXISTS "duty_tenant"(
  "id" integer primary key autoincrement not null,
  "duty_id" varchar not null,
  "tenant_id" integer not null,
  "quota" integer,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("duty_id") references "duties"("id") on delete cascade,
  foreign key("tenant_id") references "tenants"("id") on delete cascade
);
CREATE UNIQUE INDEX "duty_tenant_duty_id_tenant_id_unique" on "duty_tenant"(
  "duty_id",
  "tenant_id"
);
CREATE TABLE IF NOT EXISTS "ex_officio_duties"(
  "id" integer primary key autoincrement not null,
  "source_duty_id" varchar not null,
  "target_duty_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("source_duty_id") references "duties"("id") on delete cascade,
  foreign key("target_duty_id") references "duties"("id") on delete cascade
);
CREATE UNIQUE INDEX "ex_officio_duties_source_duty_id_target_duty_id_unique" on "ex_officio_duties"(
  "source_duty_id",
  "target_duty_id"
);
CREATE TABLE IF NOT EXISTS "agenda_item_notes"(
  "id" varchar not null,
  "agenda_item_id" varchar not null,
  "yjs_state" text,
  "notes_html" text,
  "updated_by" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "version" integer not null default '0',
  foreign key("agenda_item_id") references "agenda_items"("id") on delete cascade,
  foreign key("updated_by") references "users"("id") on delete set null,
  primary key("id")
);
CREATE UNIQUE INDEX "agenda_item_notes_agenda_item_id_unique" on "agenda_item_notes"(
  "agenda_item_id"
);
CREATE TABLE IF NOT EXISTS "comment_reactions"(
  "id" varchar not null,
  "comment_id" varchar not null,
  "user_id" varchar not null,
  "emoji" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("comment_id") references "comments"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("id")
);
CREATE UNIQUE INDEX "comment_reactions_comment_id_user_id_emoji_unique" on "comment_reactions"(
  "comment_id",
  "user_id",
  "emoji"
);
CREATE INDEX "comment_reactions_comment_id_emoji_index" on "comment_reactions"(
  "comment_id",
  "emoji"
);
CREATE TABLE IF NOT EXISTS "comment_poll_votes"(
  "id" varchar not null,
  "comment_id" varchar not null,
  "user_id" varchar not null,
  "option_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("comment_id") references "comments"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("id")
);
CREATE UNIQUE INDEX "comment_poll_votes_comment_id_user_id_option_id_unique" on "comment_poll_votes"(
  "comment_id",
  "user_id",
  "option_id"
);
CREATE INDEX "comment_poll_votes_comment_id_option_id_index" on "comment_poll_votes"(
  "comment_id",
  "option_id"
);
CREATE TABLE IF NOT EXISTS "votes"(
  "id" varchar not null,
  "agenda_item_id" varchar not null,
  "is_main" tinyint(1) not null default('0'),
  "student_vote" varchar,
  "decision" varchar,
  "student_benefit" varchar,
  "order" integer not null default('0'),
  "created_at" datetime,
  "updated_at" datetime,
  "is_consensus" tinyint(1) not null default('0'),
  "title" text,
  "note" text,
  foreign key("agenda_item_id") references "agenda_items"("id") on delete cascade on update no action,
  primary key("id")
);
CREATE INDEX "votes_agenda_item_id_is_main_index" on "votes"(
  "agenda_item_id",
  "is_main"
);
CREATE TABLE IF NOT EXISTS "forms"(
  "id" varchar not null,
  "name" text not null,
  "description" text,
  "tenant_id" integer not null,
  "path" text,
  "publish_time" datetime,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "deleted_at" datetime,
  foreign key("tenant_id") references "tenants"("id") on delete cascade on update no action,
  primary key("id")
);
CREATE INDEX "form_fields_form_id_order_index" on "form_fields"(
  "form_id",
  "order"
);
CREATE INDEX "root_subject" on "activity_log"(
  "root_subject_type",
  "root_subject_id"
);
CREATE TABLE IF NOT EXISTS "cadences"(
  "id" varchar not null,
  "institution_id" varchar,
  "start_date" date not null,
  "end_date" date not null,
  "created_at" datetime,
  "updated_at" datetime,
  "start_meeting_id" varchar,
  "end_meeting_id" varchar,
  foreign key("institution_id") references "institutions"("id") on delete cascade on update no action,
  foreign key("start_meeting_id") references "meetings"("id") on delete set null,
  foreign key("end_meeting_id") references "meetings"("id") on delete set null,
  primary key("id")
);
CREATE UNIQUE INDEX "cadences_institution_id_start_date_unique" on "cadences"(
  "institution_id",
  "start_date"
);
CREATE TABLE IF NOT EXISTS "institution_secretaries"(
  "id" varchar not null,
  "institution_id" varchar not null,
  "cadence_id" varchar not null,
  "user_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("institution_id") references "institutions"("id") on delete cascade,
  foreign key("cadence_id") references "cadences"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("id")
);
CREATE UNIQUE INDEX "institution_administrators_unique" on "institution_secretaries"(
  "institution_id",
  "cadence_id",
  "user_id"
);
CREATE TABLE IF NOT EXISTS "banners"(
  "id" integer primary key autoincrement not null,
  "title" varchar not null,
  "link_url" text not null,
  "lang" varchar not null default('lt'),
  "order" integer not null,
  "is_active" integer not null default('1'),
  "tenant_id" integer not null default('1'),
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "deleted_at" datetime,
  foreign key("tenant_id") references "tenants"("id") on delete no action on update no action
);
CREATE UNIQUE INDEX "banners_order_padalinys_id_unique" on "banners"(
  "order",
  "tenant_id"
);
CREATE INDEX "banners_padalinys_id_foreign" on "banners"("tenant_id");
CREATE TABLE IF NOT EXISTS "push_subscriptions"(
  "id" integer primary key autoincrement not null,
  "subscribable_type" varchar not null,
  "subscribable_id" varchar not null,
  "endpoint" varchar not null,
  "public_key" varchar,
  "auth_token" varchar,
  "content_encoding" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "device_name" varchar
);
CREATE INDEX "push_subscriptions_subscribable_morph_idx" on "push_subscriptions"(
  "subscribable_type",
  "subscribable_id"
);
CREATE UNIQUE INDEX "push_subscriptions_endpoint_unique" on "push_subscriptions"(
  "endpoint"
);
CREATE TABLE IF NOT EXISTS "tenant_homepage_contents"(
  "id" integer primary key autoincrement not null,
  "tenant_id" integer not null,
  "content_id" integer not null,
  "locale" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("content_id") references "contents"("id") on delete cascade,
  foreign key("tenant_id") references "tenants"("id") on delete cascade
);
CREATE UNIQUE INDEX "tenant_homepage_contents_tenant_id_locale_unique" on "tenant_homepage_contents"(
  "tenant_id",
  "locale"
);
CREATE UNIQUE INDEX "tenant_homepage_contents_content_id_unique" on "tenant_homepage_contents"(
  "content_id"
);
CREATE TABLE IF NOT EXISTS "tenants"(
  "id" integer primary key autoincrement not null,
  "type" varchar default('padalinys'),
  "fullname" varchar not null,
  "shortname" varchar not null,
  "alias" varchar not null,
  "phone" varchar,
  "email" varchar,
  "address" varchar,
  "shortname_vu" varchar,
  "primary_institution_id" varchar,
  "goals_enabled" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("primary_institution_id") references "institutions"("id") on delete no action on update no action
);
CREATE UNIQUE INDEX "padaliniai_shortname_unique" on "tenants"("shortname");
CREATE TABLE IF NOT EXISTS "support_services"(
  "id" integer primary key autoincrement not null,
  "name" text not null,
  "slug" varchar not null,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "support_services_slug_unique" on "support_services"(
  "slug"
);
CREATE TABLE IF NOT EXISTS "support_request_types"(
  "id" integer primary key autoincrement not null,
  "name" text not null,
  "slug" varchar not null,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "support_request_types_slug_unique" on "support_request_types"(
  "slug"
);
CREATE TABLE IF NOT EXISTS "support_request_areas"(
  "id" integer primary key autoincrement not null,
  "support_service_id" integer not null,
  "name" text not null,
  "slug" varchar not null,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("support_service_id") references "support_services"("id") on delete cascade
);
CREATE UNIQUE INDEX "support_request_areas_support_service_id_slug_unique" on "support_request_areas"(
  "support_service_id",
  "slug"
);
CREATE TABLE IF NOT EXISTS "support_requests"(
  "id" varchar not null,
  "created_by" varchar,
  "assigned_to" varchar,
  "support_service_id" integer not null,
  "support_request_type_id" integer not null,
  "support_request_area_id" integer not null,
  "reporter_name" varchar,
  "reporter_email" varchar,
  "visibility" varchar not null default 'private',
  "status" varchar not null default 'new',
  "title" varchar not null,
  "description" text not null,
  "context_url" text,
  "selected_text" text,
  "locale" varchar not null default 'lt',
  "resolved_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "context" text,
  foreign key("created_by") references "users"("id") on delete set null,
  foreign key("assigned_to") references "users"("id") on delete set null,
  foreign key("support_service_id") references "support_services"("id") on delete cascade,
  foreign key("support_request_type_id") references "support_request_types"("id") on delete cascade,
  foreign key("support_request_area_id") references "support_request_areas"("id") on delete cascade,
  primary key("id")
);
CREATE INDEX "support_requests_created_by_created_at_index" on "support_requests"(
  "created_by",
  "created_at"
);
CREATE INDEX "support_requests_assigned_to_status_index" on "support_requests"(
  "assigned_to",
  "status"
);
CREATE INDEX "support_requests_visibility_status_created_at_index" on "support_requests"(
  "visibility",
  "status",
  "created_at"
);
CREATE TABLE IF NOT EXISTS "role_support_request"(
  "support_request_id" varchar not null,
  "role_id" varchar not null,
  foreign key("support_request_id") references "support_requests"("id") on delete cascade,
  foreign key("role_id") references "roles"("id") on delete cascade,
  primary key("support_request_id", "role_id")
);
CREATE TABLE IF NOT EXISTS "tags"(
  "id" integer primary key autoincrement not null,
  "alias" varchar not null,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "name" text,
  "description" text,
  "deleted_at" datetime,
  "is_topic" tinyint(1) not null default('0'),
  "sort_order" integer not null default('0')
);
CREATE UNIQUE INDEX "tags_alias_unique" on "tags"("alias");
CREATE TABLE IF NOT EXISTS "taggables"(
  "id" integer primary key autoincrement not null,
  "tag_id" integer not null,
  "taggable_type" varchar not null,
  "taggable_id" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("tag_id") references "tags"("id") on delete cascade
);
CREATE UNIQUE INDEX "taggables_tag_id_taggable_type_taggable_id_unique" on "taggables"(
  "tag_id",
  "taggable_type",
  "taggable_id"
);
CREATE INDEX "taggables_taggable_type_taggable_id_index" on "taggables"(
  "taggable_type",
  "taggable_id"
);
CREATE TABLE IF NOT EXISTS "event_types"(
  "id" integer primary key autoincrement not null,
  "name" text not null,
  "slug" varchar not null,
  "description" text,
  "is_active" tinyint(1) not null default '1',
  "sort_order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE UNIQUE INDEX "event_types_slug_unique" on "event_types"("slug");
CREATE TABLE IF NOT EXISTS "pages"(
  "id" integer primary key autoincrement not null,
  "title" varchar not null,
  "permalink" varchar,
  "lang" varchar not null default('lt'),
  "other_lang_id" integer,
  "is_active" tinyint(1) not null default('1'),
  "tenant_id" integer not null,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "deleted_at" datetime,
  "content_id" integer not null,
  "highlights" text,
  "layout" varchar not null default('default'),
  "meta_description" text,
  "last_edited_at" datetime,
  "show_table_of_contents" tinyint(1) not null default('1'),
  "show_title" tinyint(1) not null default('1'),
  "show_breadcrumbs" tinyint(1) not null default('1'),
  "parent_id" integer,
  "sort_order" integer not null default '0',
  foreign key("tenant_id") references "tenants"("id") on delete no action on update no action,
  foreign key("content_id") references "contents"("id") on delete cascade on update no action,
  foreign key("parent_id") references "pages"("id") on delete set null
);
CREATE INDEX "pages_other_lang_id_index" on "pages"("other_lang_id");
CREATE UNIQUE INDEX "pages_other_lang_id_unique" on "pages"("other_lang_id");
CREATE INDEX "pages_padalinys_id_foreign" on "pages"("tenant_id");
CREATE UNIQUE INDEX "pages_permalink_padalinys_id_unique" on "pages"(
  "permalink",
  "tenant_id"
);
CREATE TABLE IF NOT EXISTS "calendar"(
  "id" integer primary key autoincrement not null,
  "date" datetime not null,
  "end_date" datetime,
  "tenant_id" integer not null default('16'),
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "registration_form_id" integer,
  "title" text,
  "description" text,
  "location" text,
  "organizer" text,
  "cto_url" text,
  "facebook_url" text,
  "is_draft" tinyint(1) not null default('0'),
  "is_all_day" tinyint(1) not null default('0'),
  "is_international" tinyint(1) not null default('0'),
  "deleted_at" datetime,
  "hero_style" varchar not null default('card'),
  "meeting_id" varchar,
  "is_remote" tinyint(1) not null default('0'),
  "main_image_focal_point" varchar,
  "permalink" text,
  "event_type_id" integer,
  foreign key("event_type_id") references "event_types"("id") on delete set null on update no action,
  foreign key("tenant_id") references "tenants"("id") on delete no action on update no action,
  foreign key("meeting_id") references "meetings"("id") on delete set null on update no action
);
CREATE INDEX "calendar_meeting_id_index" on "calendar"("meeting_id");
CREATE INDEX "calendar_padalinys_id_foreign" on "calendar"("tenant_id");
CREATE TABLE IF NOT EXISTS "daily_device_metrics"(
  "id" integer primary key autoincrement not null,
  "date" date not null,
  "phone_logins" integer not null default '0',
  "tablet_logins" integer not null default '0',
  "desktop_logins" integer not null default '0',
  "pwa_launches" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "daily_device_metrics_date_unique" on "daily_device_metrics"(
  "date"
);
CREATE TABLE IF NOT EXISTS "reservation_drafts"(
  "id" integer primary key autoincrement not null,
  "user_id" varchar not null,
  "name" varchar,
  "description" text,
  "start_time" datetime,
  "end_time" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade
);
CREATE UNIQUE INDEX "reservation_drafts_user_id_unique" on "reservation_drafts"(
  "user_id"
);
CREATE TABLE IF NOT EXISTS "reservation_draft_items"(
  "id" integer primary key autoincrement not null,
  "reservation_draft_id" integer not null,
  "resource_id" varchar not null,
  "quantity" integer not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("reservation_draft_id") references "reservation_drafts"("id") on delete cascade,
  foreign key("resource_id") references "resources"("id") on delete cascade
);
CREATE UNIQUE INDEX "reservation_draft_items_reservation_draft_id_resource_id_unique" on "reservation_draft_items"(
  "reservation_draft_id",
  "resource_id"
);
CREATE INDEX "notification_digest_queue_notification_id_index" on "notification_digest_queue"(
  "notification_id"
);
CREATE TABLE IF NOT EXISTS "agenda_item_problem"(
  "agenda_item_id" varchar not null,
  "problem_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("agenda_item_id") references "agenda_items"("id") on delete cascade,
  foreign key("problem_id") references "problems"("id") on delete cascade,
  primary key("agenda_item_id", "problem_id")
);
CREATE TABLE IF NOT EXISTS "goals"(
  "id" varchar not null,
  "tenant_id" integer not null,
  "cadence_id" varchar,
  "responsible_duty_id" varchar,
  "title" text not null,
  "description" text,
  "expected_result" text,
  "evaluation" text,
  "status" varchar not null default 'planned',
  "is_public" tinyint(1) not null default '0',
  "created_by" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("tenant_id") references "tenants"("id") on delete cascade,
  foreign key("cadence_id") references "cadences"("id") on delete set null,
  foreign key("responsible_duty_id") references "duties"("id") on delete set null,
  foreign key("created_by") references "users"("id") on delete set null,
  primary key("id")
);
CREATE INDEX "goals_status_index" on "goals"("status");
CREATE TABLE IF NOT EXISTS "goal_problem"(
  "goal_id" varchar not null,
  "problem_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("goal_id") references "goals"("id") on delete cascade,
  foreign key("problem_id") references "problems"("id") on delete cascade,
  primary key("goal_id", "problem_id")
);
CREATE TABLE IF NOT EXISTS "steps"(
  "id" varchar not null,
  "goal_id" varchar,
  "problem_id" varchar,
  "title" text not null,
  "description" text,
  "happened_on" date not null,
  "agenda_item_id" varchar,
  "document_id" integer,
  "url" varchar,
  "created_by" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("goal_id") references "goals"("id") on delete cascade,
  foreign key("problem_id") references "problems"("id") on delete cascade,
  foreign key("agenda_item_id") references "agenda_items"("id") on delete set null,
  foreign key("document_id") references "documents"("id") on delete set null,
  foreign key("created_by") references "users"("id") on delete set null,
  primary key("id")
);
CREATE INDEX "steps_goal_id_happened_on_index" on "steps"(
  "goal_id",
  "happened_on"
);
CREATE INDEX "steps_problem_id_happened_on_index" on "steps"(
  "problem_id",
  "happened_on"
);
CREATE TABLE IF NOT EXISTS "step_user"(
  "step_id" varchar not null,
  "user_id" varchar not null,
  foreign key("step_id") references "steps"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("step_id", "user_id")
);
CREATE TABLE IF NOT EXISTS "content_editor_drafts"(
  "id" integer primary key autoincrement not null,
  "user_id" varchar not null,
  "kind" varchar not null,
  "identity" varchar not null,
  "snapshot" text not null,
  "revision" integer not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade
);
CREATE UNIQUE INDEX "content_editor_draft_identity" on "content_editor_drafts"(
  "user_id",
  "kind",
  "identity"
);
CREATE INDEX "content_editor_drafts_updated_at_index" on "content_editor_drafts"(
  "updated_at"
);
CREATE TABLE IF NOT EXISTS "institution_types"(
  "id" integer primary key autoincrement not null,
  "parent_id" integer,
  "title" text,
  "description" text,
  "slug" varchar,
  "extra_attributes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "short_name" text,
  foreign key("parent_id") references "institution_types"("id") on delete restrict
);
CREATE INDEX "institution_types_slug_index" on "institution_types"("slug");
CREATE TABLE IF NOT EXISTS "duty_types"(
  "id" integer primary key autoincrement not null,
  "parent_id" integer,
  "title" text,
  "description" text,
  "extra_attributes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("parent_id") references "duty_types"("id") on delete restrict
);
CREATE TABLE IF NOT EXISTS "institution_institution_type"(
  "institution_id" varchar not null,
  "institution_type_id" integer not null,
  foreign key("institution_id") references "institutions"("id") on delete cascade,
  foreign key("institution_type_id") references "institution_types"("id") on delete restrict,
  primary key("institution_id", "institution_type_id")
);
CREATE TABLE IF NOT EXISTS "duty_duty_type"(
  "duty_id" varchar not null,
  "duty_type_id" integer not null,
  foreign key("duty_id") references "duties"("id") on delete cascade,
  foreign key("duty_type_id") references "duty_types"("id") on delete restrict,
  primary key("duty_id", "duty_type_id")
);
CREATE TABLE IF NOT EXISTS "role_can_attach_duty_types"(
  "role_id" varchar not null,
  "duty_type_id" integer not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("role_id") references "roles"("id") on delete cascade,
  foreign key("duty_type_id") references "duty_types"("id") on delete restrict,
  primary key("role_id", "duty_type_id")
);
CREATE TABLE IF NOT EXISTS "type_assignment_orphans"(
  "id" integer primary key autoincrement not null,
  "assignment" text not null,
  "reason" varchar not null,
  "archived_at" datetime not null
);
CREATE TABLE IF NOT EXISTS "institution_activity_requests"(
  "id" varchar not null,
  "send_id" varchar not null,
  "institution_id" varchar not null,
  "recipient_id" varchar not null,
  "requested_by_id" varchar,
  "task_id" varchar,
  "period_start" date not null,
  "note" text,
  "answer" varchar,
  "answered_at" datetime,
  "resolved_at" datetime,
  "meeting_id" varchar,
  "check_in_id" varchar,
  "expires_at" datetime not null,
  "created_at" datetime,
  "updated_at" datetime,
  "campaign_type" varchar not null default 'activity_confirmation',
  "period_end" date,
  "locale" varchar,
  "resolution_source" varchar,
  "resolved_by_request_id" varchar,
  foreign key("check_in_id") references "institution_check_ins"("id") on delete set null on update no action,
  foreign key("meeting_id") references "meetings"("id") on delete set null on update no action,
  foreign key("task_id") references "tasks"("id") on delete set null on update no action,
  foreign key("requested_by_id") references "users"("id") on delete set null on update no action,
  foreign key("recipient_id") references "users"("id") on delete cascade on update no action,
  foreign key("institution_id") references "institutions"("id") on delete cascade on update no action,
  foreign key("resolved_by_request_id") references "institution_activity_requests"("id") on delete set null,
  primary key("id")
);
CREATE INDEX "institution_activity_requests_institution_id_resolved_at_index" on "institution_activity_requests"(
  "institution_id",
  "resolved_at"
);
CREATE INDEX "institution_activity_requests_send_id_index" on "institution_activity_requests"(
  "send_id"
);
CREATE INDEX "activity_request_audience_index" on "institution_activity_requests"(
  "institution_id",
  "recipient_id",
  "campaign_type"
);
CREATE TABLE IF NOT EXISTS "institution_activity_request_results"(
  "id" integer primary key autoincrement not null,
  "request_id" varchar not null,
  "meeting_id" varchar,
  "check_in_id" varchar,
  foreign key("request_id") references "institution_activity_requests"("id") on delete cascade,
  foreign key("meeting_id") references "meetings"("id") on delete set null,
  foreign key("check_in_id") references "institution_check_ins"("id") on delete set null
);
CREATE TABLE IF NOT EXISTS "support_request_user"(
  "support_request_id" varchar not null,
  "user_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("support_request_id") references "support_requests"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("support_request_id", "user_id")
);
CREATE TABLE IF NOT EXISTS "documents"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "title" varchar not null,
  "sharepoint_id" varchar not null,
  "eTag" varchar,
  "document_date" date,
  "institution_id" varchar,
  "content_type" varchar,
  "language" varchar,
  "summary" text,
  "anonymous_url" text,
  "sharepoint_site_id" varchar not null,
  "sharepoint_list_id" varchar not null,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "checked_at" datetime,
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "effective_date" date,
  "expiration_date" date,
  "sync_status" varchar not null default('pending'),
  "sync_error_message" text,
  "sync_attempts" integer not null default('0'),
  "last_sync_attempt_at" datetime,
  "sharepoint_permission_id" varchar,
  "link_url" text,
  "meeting_id" varchar,
  "status" varchar not null default 'pending',
  "removed_from_sharepoint_at" datetime,
  "published_at" datetime,
  "published_by" varchar,
  "sharepoint_drive_item_id" varchar,
  "sharepoint_path" varchar,
  "sharepoint_web_url" text,
  "sharepoint_modified_at" datetime,
  "sharepoint_institution_label" varchar,
  "thumbnail_path" varchar,
  "thumbnail_etag" varchar,
  foreign key("meeting_id") references "meetings"("id") on delete set null on update no action,
  foreign key("institution_id") references "institutions"("id") on delete set null on update no action,
  foreign key("published_by") references "users"("id") on delete set null
);
CREATE INDEX "documents_content_type_index" on "documents"("content_type");
CREATE INDEX "documents_language_index" on "documents"("language");
CREATE INDEX "documents_meeting_id_index" on "documents"("meeting_id");
CREATE UNIQUE INDEX "documents_sharepoint_id_unique" on "documents"(
  "sharepoint_id"
);
CREATE INDEX "documents_status_index" on "documents"("status");
CREATE INDEX "documents_sharepoint_drive_item_id_index" on "documents"(
  "sharepoint_drive_item_id"
);
CREATE TABLE IF NOT EXISTS "sharepoint_folders"(
  "drive_item_id" varchar not null,
  "parent_id" varchar,
  "name" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  primary key("drive_item_id")
);
CREATE INDEX "sharepoint_folders_parent_id_index" on "sharepoint_folders"(
  "parent_id"
);
CREATE TABLE IF NOT EXISTS "institution_links"(
  "id" integer primary key autoincrement not null,
  "source_institution_id" varchar not null,
  "target_institution_id" varchar not null,
  "kind" varchar not null default 'related',
  "mutual" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "passes" text,
  foreign key("source_institution_id") references "institutions"("id") on delete cascade,
  foreign key("target_institution_id") references "institutions"("id") on delete cascade
);
CREATE UNIQUE INDEX "institution_links_pair_unique" on "institution_links"(
  "source_institution_id",
  "target_institution_id"
);
CREATE TABLE IF NOT EXISTS "institution_type_links"(
  "id" integer primary key autoincrement not null,
  "source_type_id" integer not null,
  "target_type_id" integer not null,
  "kind" varchar not null default 'related',
  "mutual" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "scope" varchar not null default 'same_tenant',
  "passes" text,
  foreign key("source_type_id") references "institution_types"("id") on delete cascade,
  foreign key("target_type_id") references "institution_types"("id") on delete cascade
);
CREATE TABLE IF NOT EXISTS "pending_uploads"(
  "id" varchar not null,
  "user_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "news"(
  "id" integer primary key autoincrement not null,
  "title" varchar not null,
  "permalink" varchar,
  "short" text not null,
  "lang" varchar not null default('lt'),
  "other_lang_id" integer,
  "important" tinyint(1) not null default('0'),
  "tenant_id" integer not null,
  "publish_time" datetime,
  "main_points" text,
  "read_more" varchar,
  "draft" tinyint(1) default('0'),
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "deleted_at" datetime,
  "content_id" integer not null,
  "highlights" text,
  "last_edited_at" datetime,
  "show_breadcrumbs" tinyint(1) not null default('1'),
  foreign key("content_id") references "contents"("id") on delete cascade on update no action,
  foreign key("tenant_id") references "tenants"("id") on delete no action on update no action
);
CREATE INDEX "news_other_lang_id_index" on "news"("other_lang_id");
CREATE UNIQUE INDEX "news_other_lang_id_unique" on "news"("other_lang_id");
CREATE INDEX "news_padalinys_id_foreign" on "news"("tenant_id");
CREATE UNIQUE INDEX "news_permalink_padalinys_id_unique" on "news"(
  "permalink",
  "tenant_id"
);
CREATE TABLE IF NOT EXISTS "duty_names"(
  "id" varchar not null,
  "duty_id" varchar not null,
  "name" text not null,
  "used_until" date not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("duty_id") references "duties"("id") on delete cascade,
  primary key("id")
);
CREATE INDEX "duty_names_duty_id_used_until_index" on "duty_names"(
  "duty_id",
  "used_until"
);
CREATE TABLE IF NOT EXISTS "mailing_lists"(
  "id" varchar not null,
  "tenant_id" integer not null,
  "address" varchar not null,
  "mailman_list_id" varchar,
  "display_name" varchar not null,
  "description" text,
  "mode" varchar not null default('unmanaged'),
  "archive_policy" varchar,
  "member_count" integer not null default('0'),
  "posts_last_year" integer not null default('0'),
  "last_post_at" datetime,
  "last_synced_at" datetime,
  "last_sync_status" varchar,
  "last_sync_error" text,
  "archive_fetched_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "archive_head_hash" varchar,
  "archive_backfill_offset" integer not null default '0',
  "archive_backfill_total" integer not null default '0',
  "archive_backfilled_at" datetime,
  "pending_delivery_settings" text,
  "archive_pending_messages" text,
  foreign key("tenant_id") references "tenants"("id") on delete cascade on update no action,
  primary key("id")
);
CREATE UNIQUE INDEX "mailing_lists_address_unique" on "mailing_lists"(
  "address"
);
CREATE UNIQUE INDEX "mailing_lists_mailman_list_id_unique" on "mailing_lists"(
  "mailman_list_id"
);
CREATE INDEX "mailing_lists_mode_index" on "mailing_lists"("mode");
CREATE TABLE IF NOT EXISTS "mailing_list_sources"(
  "id" varchar not null,
  "mailing_list_id" varchar not null,
  "type" varchar not null,
  "source_id" varchar,
  "filters" text,
  "address_mode" varchar not null default('holder'),
  "email" varchar,
  "display_name" varchar,
  "note" varchar,
  "expires_on" date,
  "created_by" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("created_by") references "users"("id") on delete set null on update no action,
  foreign key("mailing_list_id") references "mailing_lists"("id") on delete cascade on update no action,
  primary key("id")
);
CREATE INDEX "mailing_list_sources_type_source_id_index" on "mailing_list_sources"(
  "type",
  "source_id"
);
CREATE TABLE IF NOT EXISTS "mailing_list_members"(
  "id" integer primary key autoincrement not null,
  "mailing_list_id" varchar not null,
  "email" varchar not null,
  "display_name" varchar,
  "user_id" varchar,
  "reasons" text,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete set null on update no action,
  foreign key("mailing_list_id") references "mailing_lists"("id") on delete cascade on update no action
);
CREATE INDEX "mailing_list_members_email_index" on "mailing_list_members"(
  "email"
);
CREATE UNIQUE INDEX "mailing_list_members_mailing_list_id_email_unique" on "mailing_list_members"(
  "mailing_list_id",
  "email"
);
CREATE TABLE IF NOT EXISTS "mailing_list_messages"(
  "id" integer primary key autoincrement not null,
  "mailing_list_id" varchar not null,
  "message_id_hash" varchar not null,
  "thread_id" varchar,
  "subject" varchar,
  "sender_name" varchar,
  "sender_email" varchar,
  "sent_at" datetime,
  "body_text" text,
  "attachments" text,
  "url" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("mailing_list_id") references "mailing_lists"("id") on delete cascade on update no action
);
CREATE UNIQUE INDEX "mailing_list_messages_mailing_list_id_message_id_hash_unique" on "mailing_list_messages"(
  "mailing_list_id",
  "message_id_hash"
);
CREATE INDEX "mailing_list_messages_mailing_list_id_sent_at_index" on "mailing_list_messages"(
  "mailing_list_id",
  "sent_at"
);
CREATE TABLE IF NOT EXISTS "job_batches"(
  "id" varchar not null,
  "name" varchar not null,
  "total_jobs" integer not null,
  "pending_jobs" integer not null,
  "failed_jobs" integer not null,
  "failed_job_ids" text not null,
  "options" text,
  "cancelled_at" integer,
  "created_at" integer not null,
  "finished_at" integer,
  primary key("id")
);
CREATE UNIQUE INDEX "institution_type_links_scope_unique" on "institution_type_links"(
  "source_type_id",
  "target_type_id",
  "scope"
);
CREATE TABLE IF NOT EXISTS "public_urls"(
  "id" integer primary key autoincrement not null,
  "urlable_type" varchar not null,
  "urlable_id" varchar not null,
  "locale" varchar not null,
  "url" varchar not null,
  "created_at" datetime,
  "updated_at" datetime
);
CREATE UNIQUE INDEX "public_urls_url_unique" on "public_urls"("url");
CREATE INDEX "public_urls_urlable_type_urlable_id_index" on "public_urls"(
  "urlable_type",
  "urlable_id"
);
CREATE INDEX "public_urls_urlable_type_urlable_id_locale_index" on "public_urls"(
  "urlable_type",
  "urlable_id",
  "locale"
);
CREATE UNIQUE INDEX "institutions_alias_unique" on "institutions"("alias");
CREATE UNIQUE INDEX "roles_purpose_unique" on "roles"("purpose");
CREATE TABLE IF NOT EXISTS "responsibility_grants"(
  "id" varchar not null,
  "role_id" varchar not null,
  "grantee_type" varchar not null,
  "grantee_id" varchar not null,
  "scope_type" varchar,
  "scope_id" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("role_id") references "roles"("id") on delete cascade,
  primary key("id")
);
CREATE UNIQUE INDEX "responsibility_grants_unique" on "responsibility_grants"(
  "role_id",
  "grantee_type",
  "grantee_id",
  "scope_type",
  "scope_id"
);
CREATE INDEX "responsibility_grants_grantee" on "responsibility_grants"(
  "grantee_type",
  "grantee_id"
);
CREATE INDEX "responsibility_grants_scope" on "responsibility_grants"(
  "scope_type",
  "scope_id"
);
CREATE TABLE IF NOT EXISTS "institution_status_snapshots"(
  "id" integer primary key autoincrement not null,
  "taken_on" date not null,
  "tenant_id" integer not null,
  "all" integer not null,
  "needs_attention" integer not null,
  "overdue" integer not null,
  "approaching" integer not null,
  "no_activity" integer not null,
  "recent_check_in" integer not null,
  "current" integer not null,
  "meetings_held" integer not null,
  "meetings_registered" integer not null,
  "check_ins_registered" integer not null,
  "entered_attention" integer not null,
  "left_attention" integer not null,
  "is_reconstructed" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "institution_statuses" text,
  "meeting_ids" text,
  "population_added" integer not null default '0',
  "population_removed" integer not null default '0',
  foreign key("tenant_id") references "tenants"("id") on delete cascade
);
CREATE UNIQUE INDEX "institution_status_snapshots_taken_on_tenant_id_unique" on "institution_status_snapshots"(
  "taken_on",
  "tenant_id"
);
CREATE TABLE IF NOT EXISTS "rep_metric_snapshots"(
  "id" integer primary key autoincrement not null,
  "taken_on" date not null,
  "window_days" integer not null,
  "metrics" text not null,
  "is_baseline" tinyint(1) not null default('0'),
  "created_at" datetime,
  "updated_at" datetime,
  "tenant_id" integer,
  "scope_key" varchar not null default 'global',
  "definition_version" integer not null default '1',
  "is_reconstructed" tinyint(1) not null default '0',
  "measured_at" datetime,
  "contributors" text,
  "supplementary" text,
  foreign key("tenant_id") references "tenants"("id")
);
CREATE INDEX "rep_metric_snapshots_is_baseline_index" on "rep_metric_snapshots"(
  "is_baseline"
);
CREATE UNIQUE INDEX "rep_metrics_scope_day_unique" on "rep_metric_snapshots"(
  "taken_on",
  "scope_key",
  "window_days",
  "definition_version"
);
CREATE TABLE IF NOT EXISTS "duties"(
  "id" varchar not null,
  "institution_id" varchar not null,
  "order" integer not null default('0'),
  "email" varchar,
  "places_to_occupy" integer,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "deleted_at" datetime,
  "name" text,
  "description" text,
  "contacts_grouping" varchar not null default('none'),
  "is_active" tinyint(1) not null default('1'),
  primary key("id")
);
CREATE INDEX "duties_institution_id_foreign" on "duties"("institution_id");
CREATE TABLE IF NOT EXISTS "duty_successions"(
  "id" integer primary key autoincrement not null,
  "predecessor_id" varchar not null,
  "successor_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  "effective_on" date not null,
  foreign key("successor_id") references "duties"("id") on delete cascade on update no action,
  foreign key("predecessor_id") references "duties"("id") on delete cascade on update no action
);
CREATE UNIQUE INDEX "duty_successions_link_unique" on "duty_successions"(
  "predecessor_id",
  "successor_id",
  "effective_on"
);
CREATE TABLE IF NOT EXISTS "user_microsoft_identities"(
  "id" integer primary key autoincrement not null,
  "user_id" varchar not null,
  "microsoft_tenant_id" varchar not null,
  "microsoft_object_id" varchar not null,
  "principal_name" varchar not null,
  "last_login_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade
);
CREATE UNIQUE INDEX "user_microsoft_identities_account_unique" on "user_microsoft_identities"(
  "microsoft_tenant_id",
  "microsoft_object_id"
);
CREATE TABLE IF NOT EXISTS "knowledge_sections"(
  "id" varchar not null,
  "title" text not null,
  "description" text,
  "kind" varchar not null default 'topic',
  "date" date,
  "order" integer not null default '0',
  "tenant_id" integer,
  "created_by" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("tenant_id") references "tenants"("id") on delete cascade,
  foreign key("created_by") references "users"("id") on delete set null,
  primary key("id")
);
CREATE TABLE IF NOT EXISTS "learning_steps"(
  "id" varchar not null,
  "key" varchar,
  "is_system" tinyint(1) not null default '0',
  "kind" varchar not null,
  "title" text,
  "description" text,
  "action_label" text,
  "action_url" text,
  "order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "reviewed_at" datetime,
  "created_by" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("created_by") references "users"("id") on delete set null,
  primary key("id")
);
CREATE UNIQUE INDEX "learning_steps_key_unique" on "learning_steps"("key");
CREATE TABLE IF NOT EXISTS "knowledge_items"(
  "id" varchar not null,
  "key" varchar,
  "kind" varchar not null default 'term',
  "knowledge_section_id" varchar,
  "tenant_id" integer,
  "title" text not null,
  "abbreviation" text,
  "summary" text,
  "description" text,
  "order" integer not null default '0',
  "is_active" tinyint(1) not null default '1',
  "counts_in_progress" tinyint(1) not null default '1',
  "reviewed_at" datetime,
  "created_by" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("knowledge_section_id") references "knowledge_sections"("id") on delete set null,
  foreign key("tenant_id") references "tenants"("id") on delete cascade,
  foreign key("created_by") references "users"("id") on delete set null,
  primary key("id")
);
CREATE UNIQUE INDEX "knowledge_items_key_unique" on "knowledge_items"("key");
CREATE TABLE IF NOT EXISTS "learning_audiences"(
  "id" varchar not null,
  "audienceable_type" varchar not null,
  "audienceable_id" varchar not null,
  "type" varchar not null,
  "source_id" varchar,
  "tenant_id" integer,
  "importance" varchar not null,
  "stage" varchar,
  "description" text,
  "order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("tenant_id") references "tenants"("id") on delete cascade,
  primary key("id")
);
CREATE INDEX "learning_audiences_audienceable_type_audienceable_id_index" on "learning_audiences"(
  "audienceable_type",
  "audienceable_id"
);
CREATE INDEX "learning_audiences_type_source_id_index" on "learning_audiences"(
  "type",
  "source_id"
);
CREATE TABLE IF NOT EXISTS "knowledge_item_sources"(
  "id" integer primary key autoincrement not null,
  "knowledge_item_id" varchar not null,
  "locale" varchar not null,
  "document_id" integer,
  "url" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "checked_at" datetime,
  "check_status" integer,
  "check_failures" integer not null default '0',
  "content_version" varchar,
  "thumbnail_path" varchar,
  "thumbnail_version" varchar,
  foreign key("knowledge_item_id") references "knowledge_items"("id") on delete cascade,
  foreign key("document_id") references "documents"("id") on delete set null
);
CREATE UNIQUE INDEX "knowledge_item_sources_knowledge_item_id_locale_unique" on "knowledge_item_sources"(
  "knowledge_item_id",
  "locale"
);
CREATE TABLE IF NOT EXISTS "learning_progress"(
  "id" integer primary key autoincrement not null,
  "progressable_type" varchar not null,
  "progressable_id" varchar not null,
  "user_id" varchar not null,
  "status" varchar not null,
  "completed_at" datetime not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade
);
CREATE INDEX "learning_progress_progressable_type_progressable_id_index" on "learning_progress"(
  "progressable_type",
  "progressable_id"
);
CREATE UNIQUE INDEX "learning_progress_user_unique" on "learning_progress"(
  "progressable_type",
  "progressable_id",
  "user_id"
);
CREATE TABLE IF NOT EXISTS "knowledge_links"(
  "from_item_id" varchar not null,
  "to_item_id" varchar not null,
  foreign key("from_item_id") references "knowledge_items"("id") on delete cascade,
  foreign key("to_item_id") references "knowledge_items"("id") on delete cascade,
  primary key("from_item_id", "to_item_id")
);
CREATE TABLE IF NOT EXISTS "knowledge_item_subjects"(
  "id" integer primary key autoincrement not null,
  "knowledge_item_id" varchar not null,
  "subject_type" varchar not null,
  "subject_id" varchar not null,
  foreign key("knowledge_item_id") references "knowledge_items"("id") on delete cascade
);
CREATE UNIQUE INDEX "knowledge_item_subjects_unique" on "knowledge_item_subjects"(
  "knowledge_item_id",
  "subject_type",
  "subject_id"
);
CREATE INDEX "knowledge_item_subjects_subject_type_subject_id_index" on "knowledge_item_subjects"(
  "subject_type",
  "subject_id"
);
CREATE TABLE IF NOT EXISTS "comments"(
  "id" varchar not null,
  "parent_id" varchar,
  "thread_root_id" varchar,
  "commentable_type" varchar not null,
  "commentable_id" varchar not null,
  "user_id" varchar,
  "kind" varchar not null default('comment'),
  "body" text not null,
  "metadata" text,
  "mentioned_user_ids" text,
  "resolved_at" datetime,
  "resolved_by" varchar,
  "edited_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "erased_at" datetime,
  "title" varchar,
  "author_dutiable_id" varchar,
  foreign key("parent_id") references "comments"("id") on delete set null on update no action,
  foreign key("user_id") references "users"("id") on delete no action on update no action,
  foreign key("resolved_by") references "users"("id") on delete set null on update no action,
  foreign key("author_dutiable_id") references "dutiables"("id") on delete set null,
  primary key("id")
);
CREATE INDEX "comments_commentable_type_commentable_id_created_at_index" on "comments"(
  "commentable_type",
  "commentable_id",
  "created_at"
);
CREATE INDEX "comments_parent_id_index" on "comments"("parent_id");
CREATE INDEX "comments_resolved_at_index" on "comments"("resolved_at");
CREATE INDEX "comments_thread_root_id_index" on "comments"("thread_root_id");
CREATE INDEX "comments_user_id_index" on "comments"("user_id");
CREATE INDEX "comments_commentable_type_commentable_id_kind_index" on "comments"(
  "commentable_type",
  "commentable_id",
  "kind"
);
CREATE TABLE IF NOT EXISTS "tree_ornaments"(
  "id" varchar not null,
  "year" integer not null,
  "user_id" varchar not null,
  "kind" varchar not null,
  "color" varchar,
  "string_length" integer not null,
  "x" numeric not null,
  "y" numeric not null,
  "greeting" varchar,
  "greeting_hidden_at" datetime,
  "hung_at" datetime not null,
  "created_at" datetime,
  "updated_at" datetime,
  "second_color" varchar,
  "finish" varchar not null default 'plywood',
  "cord" varchar not null default 'twine',
  "border" varchar not null default 'straw',
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("id")
);
CREATE UNIQUE INDEX "tree_ornaments_year_user_id_unique" on "tree_ornaments"(
  "year",
  "user_id"
);
CREATE TABLE IF NOT EXISTS "tree_ornament_hearts"(
  "id" varchar not null,
  "tree_ornament_id" varchar not null,
  "user_id" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("tree_ornament_id") references "tree_ornaments"("id") on delete cascade,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("id")
);
CREATE UNIQUE INDEX "tree_ornament_hearts_tree_ornament_id_user_id_unique" on "tree_ornament_hearts"(
  "tree_ornament_id",
  "user_id"
);
CREATE TABLE IF NOT EXISTS "advent_doors"(
  "id" varchar not null,
  "year" integer not null,
  "user_id" varchar not null,
  "day" integer not null,
  "opened_at" datetime not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade,
  primary key("id")
);
CREATE UNIQUE INDEX "advent_doors_year_user_id_day_unique" on "advent_doors"(
  "year",
  "user_id",
  "day"
);
CREATE TABLE IF NOT EXISTS "season_unlocks"(
  "id" varchar not null,
  "year" integer not null,
  "user_id" varchar not null,
  "tier" varchar not null,
  "tenant_id" integer,
  "unlocked_at" datetime not null,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade,
  foreign key("tenant_id") references "tenants"("id") on delete set null,
  primary key("id")
);
CREATE UNIQUE INDEX "season_unlocks_year_user_id_tier_unique" on "season_unlocks"(
  "year",
  "user_id",
  "tier"
);
CREATE TABLE IF NOT EXISTS "users"(
  "id" varchar not null,
  "email" varchar,
  "phone" varchar,
  "name" varchar not null,
  "password" varchar,
  "is_active" tinyint(1) not null default('1'),
  "email_verified_at" datetime,
  "remember_token" varchar,
  "last_action" datetime,
  "microsoft_token" text,
  "updated_at" datetime not null default CURRENT_TIMESTAMP,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "profile_photo_path" varchar,
  "deleted_at" datetime,
  "facebook_url" varchar,
  "pronouns" text,
  "show_pronouns" tinyint(1) not null default('0'),
  "tutorial_progress" text,
  "notification_preferences" text,
  "profile_photo_focal_point" varchar,
  "ui_preferences" text,
  primary key("id")
);
CREATE UNIQUE INDEX "users_email_unique" on "users"("email");
CREATE TABLE IF NOT EXISTS "knowledge_item_structure_nodes"(
  "id" integer primary key autoincrement not null,
  "knowledge_item_id" varchar not null,
  "graph" varchar not null,
  "node" varchar,
  "order" integer not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("knowledge_item_id") references "knowledge_items"("id") on delete cascade
);
CREATE UNIQUE INDEX "knowledge_item_structure_nodes_knowledge_item_id_graph_unique" on "knowledge_item_structure_nodes"(
  "knowledge_item_id",
  "graph"
);
CREATE UNIQUE INDEX "knowledge_item_structure_nodes_graph_node_unique" on "knowledge_item_structure_nodes"(
  "graph",
  "node"
);
CREATE INDEX "activity_log_causer_created_idx" on "activity_log"(
  "causer_type",
  "causer_id",
  "created_at"
);
CREATE INDEX "activity_log_root_created_idx" on "activity_log"(
  "root_subject_type",
  "root_subject_id",
  "created_at"
);
CREATE TABLE IF NOT EXISTS "emblems"(
  "id" integer primary key autoincrement not null,
  "alias" varchar not null,
  "name" text not null,
  "description" text not null,
  "hung_line" text,
  "tenant_id" integer,
  "used_from" integer,
  "used_until" integer,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("tenant_id") references "tenants"("id") on delete set null
);
CREATE UNIQUE INDEX "emblems_alias_unique" on "emblems"("alias");
CREATE TABLE IF NOT EXISTS "reservation_merge_redirects"(
  "source_reservation_id" varchar not null,
  "target_reservation_id" varchar not null,
  foreign key("target_reservation_id") references "reservations"("id") on delete cascade,
  primary key("source_reservation_id")
);
CREATE UNIQUE INDEX "notification_digest_recipient_unique" on "notification_digest_queue"(
  "notification_id",
  "user_id"
);
CREATE TABLE IF NOT EXISTS "notification_deliveries"(
  "delivery_key" varchar not null,
  "created_at" datetime not null default CURRENT_TIMESTAMP,
  primary key("delivery_key")
);
CREATE INDEX "notification_deliveries_created_at_index" on "notification_deliveries"(
  "created_at"
);
CREATE UNIQUE INDEX "study_programs_state_code_unique" on "study_programs"(
  "state_code"
);
CREATE TABLE IF NOT EXISTS "dutiables"(
  "duty_id" varchar not null,
  "dutiable_id" varchar not null,
  "dutiable_type" varchar not null,
  "start_date" date not null,
  "end_date" date,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "id" varchar not null,
  "additional_email" varchar,
  "additional_photo" varchar,
  "description" text,
  "use_original_duty_name" tinyint(1) not null default('0'),
  "additional_photo_focal_point" varchar,
  "via_dutiable_id" varchar,
  "tenant_id" integer,
  "study_program_note" text,
  "ended_by_institution_deactivation" tinyint(1) not null default('0'),
  "assignment_origin" varchar not null default('unknown'),
  "languages" text,
  "study_degrees" text,
  foreign key("tenant_id") references "tenants"("id") on delete set null on update no action,
  foreign key("duty_id") references "duties"("id") on delete no action on update no action,
  foreign key("via_dutiable_id") references "dutiables"("id") on delete set null on update no action,
  primary key("id")
);
CREATE INDEX "dutiables_duty_type_end_idx" on "dutiables"(
  "duty_id",
  "dutiable_type",
  "end_date"
);
CREATE INDEX "dutiables_end_date_index" on "dutiables"("end_date");
CREATE INDEX "dutiables_type_id_end_idx" on "dutiables"(
  "dutiable_type",
  "dutiable_id",
  "end_date"
);
CREATE INDEX "duties_users_duty_id_foreign" on "dutiables"("duty_id");
CREATE INDEX "duties_users_user_id_foreign" on "dutiables"("dutiable_id");
CREATE TABLE IF NOT EXISTS "dutiable_study_program"(
  "dutiable_id" varchar not null,
  "study_program_id" varchar not null,
  "position" integer not null,
  foreign key("dutiable_id") references "dutiables"("id") on delete cascade,
  foreign key("study_program_id") references "study_programs"("id") on delete restrict,
  primary key("dutiable_id", "study_program_id")
);
CREATE INDEX "dutiable_study_program_study_program_id_index" on "dutiable_study_program"(
  "study_program_id"
);
CREATE TABLE IF NOT EXISTS "approvals"(
  "id" varchar not null,
  "approvable_type" varchar not null,
  "approvable_id" varchar not null,
  "user_id" varchar,
  "decision" varchar not null,
  "step" integer not null default('1'),
  "notes" text,
  "created_at" datetime,
  "updated_at" datetime,
  "reverted_at" datetime,
  "reverted_by_id" varchar,
  "reversion_notes" text,
  "user_name" varchar,
  "reverted_by_name" varchar,
  foreign key("reverted_by_id") references "users"("id") on delete set null on update no action,
  foreign key("user_id") references "users"("id") on delete set null,
  primary key("id")
);
CREATE INDEX "approvals_approvable_type_approvable_id_index" on "approvals"(
  "approvable_type",
  "approvable_id"
);
CREATE INDEX "approvals_approvable_type_approvable_id_step_index" on "approvals"(
  "approvable_type",
  "approvable_id",
  "step"
);
CREATE TABLE IF NOT EXISTS "institution_study_program"(
  "institution_id" varchar not null,
  "study_program_id" varchar not null,
  foreign key("institution_id") references "institutions"("id") on delete cascade,
  foreign key("study_program_id") references "study_programs"("id") on delete cascade,
  primary key("institution_id", "study_program_id")
);
CREATE INDEX "institution_study_program_study_program_id_index" on "institution_study_program"(
  "study_program_id"
);
CREATE TABLE IF NOT EXISTS "mailing_list_exclusions"(
  "id" varchar not null,
  "mailing_list_id" varchar not null,
  "email" varchar not null,
  "note" varchar,
  "created_by" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "user_id" varchar,
  foreign key("mailing_list_id") references "mailing_lists"("id") on delete cascade on update no action,
  foreign key("created_by") references "users"("id") on delete set null on update no action,
  foreign key("user_id") references "users"("id") on delete set null,
  primary key("id")
);
CREATE UNIQUE INDEX "mailing_list_exclusions_mailing_list_id_email_unique" on "mailing_list_exclusions"(
  "mailing_list_id",
  "email"
);
CREATE TABLE IF NOT EXISTS "agenda_item_handoffs"(
  "id" integer primary key autoincrement not null,
  "origin_item_id" varchar not null,
  "institution_id" varchar not null,
  "agenda_item_id" varchar,
  "dismissed_at" datetime,
  "dismissed_by" varchar,
  "notified_at" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  foreign key("origin_item_id") references "agenda_items"("id") on delete cascade,
  foreign key("institution_id") references "institutions"("id") on delete cascade,
  foreign key("agenda_item_id") references "agenda_items"("id") on delete set null,
  foreign key("dismissed_by") references "users"("id") on delete set null
);
CREATE UNIQUE INDEX "agenda_item_handoffs_origin_item_id_institution_id_unique" on "agenda_item_handoffs"(
  "origin_item_id",
  "institution_id"
);
CREATE TABLE IF NOT EXISTS "agenda_items"(
  "id" varchar not null,
  "meeting_id" varchar not null,
  "matter_id" varchar,
  "created_at" datetime not null default(CURRENT_TIMESTAMP),
  "updated_at" datetime not null default(CURRENT_TIMESTAMP),
  "start_time" time,
  "order" integer not null default('0'),
  "brought_by_students" tinyint(1) not null default('0'),
  "type" varchar,
  "end_time" time,
  "title" text,
  "description" text,
  "student_position" text,
  "is_private" tinyint(1) not null default('0'),
  "public_title" text,
  "template" varchar,
  "template_data" text,
  "confirmed_at" datetime,
  "confirmed_by" varchar,
  foreign key("meeting_id") references "meetings"("id") on delete no action on update no action,
  foreign key("confirmed_by") references "users"("id") on delete set null,
  primary key("id")
);
CREATE INDEX "agenda_items_matter_id_foreign" on "agenda_items"("matter_id");
CREATE INDEX "agenda_items_meeting_id_foreign" on "agenda_items"("meeting_id");
CREATE INDEX "agenda_items_order_index" on "agenda_items"("order");
CREATE INDEX "agenda_items_template_index" on "agenda_items"("template");

INSERT INTO migrations VALUES(1,'2022_12_14_083707_create_settings_table',1);
INSERT INTO migrations VALUES(2,'2023_06_07_000001_create_pulse_tables',1);
INSERT INTO migrations VALUES(3,'2023_06_08_173009_create_vusa_table',1);
INSERT INTO migrations VALUES(4,'2023_06_13_192337_create_reservations_table',1);
INSERT INTO migrations VALUES(5,'2023_06_13_192344_create_resources_table',1);
INSERT INTO migrations VALUES(6,'2023_06_13_194037_create_reservation_resource',1);
INSERT INTO migrations VALUES(7,'2023_06_13_194040_create_reservation_user',1);
INSERT INTO migrations VALUES(8,'2023_07_09_151931_change_media_table_model_id_column_to_char26',1);
INSERT INTO migrations VALUES(9,'2023_08_25_233800_add_id_to_dutiables',1);
INSERT INTO migrations VALUES(10,'2023_08_31_151138_add_soft_deletion_columns',1);
INSERT INTO migrations VALUES(11,'2023_08_31_155056_create_role_type_table',1);
INSERT INTO migrations VALUES(12,'2023_09_01_122520_create_role_can_attach_types',1);
INSERT INTO migrations VALUES(13,'2024_02_20_165308_create_content_tables',1);
INSERT INTO migrations VALUES(14,'2024_04_28_132425_add_extra_attributes_to_navigation',1);
INSERT INTO migrations VALUES(15,'2024_06_30_210653_update_users_table',1);
INSERT INTO migrations VALUES(16,'2024_07_06_003125_remove_saziningai_tables',1);
INSERT INTO migrations VALUES(17,'2024_07_07_143628_update_users_table',1);
INSERT INTO migrations VALUES(18,'2024_07_07_204507_create_resource_categories_table',1);
INSERT INTO migrations VALUES(19,'2024_07_20_123109_rename_padaliniai_to_tenants',1);
INSERT INTO migrations VALUES(20,'2024_07_21_113925_update_institutions_table',1);
INSERT INTO migrations VALUES(21,'2024_07_23_204808_create_seo_table',1);
INSERT INTO migrations VALUES(22,'2024_07_25_194851_update_types_table',1);
INSERT INTO migrations VALUES(23,'2024_07_26_174311_create_documents_table',1);
INSERT INTO migrations VALUES(24,'2024_09_08_210708_update_duties_table',1);
INSERT INTO migrations VALUES(25,'2024_09_09_224428_update_calendar_table',1);
INSERT INTO migrations VALUES(26,'2024_09_23_155437_update_agenda_items_table',1);
INSERT INTO migrations VALUES(27,'2024_10_17_174150_update_mainpage_table',1);
INSERT INTO migrations VALUES(28,'2024_10_31_170938_update_dutiables_table',1);
INSERT INTO migrations VALUES(29,'2024_11_26_182850_create_forms_table',1);
INSERT INTO migrations VALUES(30,'2024_11_26_183656_create_form_fields_table',1);
INSERT INTO migrations VALUES(31,'2024_11_26_190438_create_registrations_table',1);
INSERT INTO migrations VALUES(32,'2024_11_26_190824_create_field_responses_table',1);
INSERT INTO migrations VALUES(33,'2024_11_30_230813_update_users_table',1);
INSERT INTO migrations VALUES(34,'2024_12_01_215242_create_memberships_table',1);
INSERT INTO migrations VALUES(35,'2024_12_03_171611_remove_contact_table',1);
INSERT INTO migrations VALUES(36,'2024_12_03_185609_fix_category_relations',1);
INSERT INTO migrations VALUES(37,'2024_12_03_203511_create_trainings_table',1);
INSERT INTO migrations VALUES(38,'2024_12_06_194322_create_programmes_table',1);
INSERT INTO migrations VALUES(39,'2024_12_10_000001_add_highlights_and_layout_to_news_and_pages',1);
INSERT INTO migrations VALUES(40,'2024_12_23_155256_update_documents_table',1);
INSERT INTO migrations VALUES(42,'2025_01_19_125232_update_navigation_table',1);
INSERT INTO migrations VALUES(43,'2025_01_25_192240_update_tenant_table',1);
INSERT INTO migrations VALUES(44,'2025_02_01_193501_rename_main_pages',1);
INSERT INTO migrations VALUES(45,'2025_06_28_204950_add_contacts_layout_to_institutions_table',1);
INSERT INTO migrations VALUES(46,'2025_06_29_132001_add_contacts_grouping_to_duties_table',1);
INSERT INTO migrations VALUES(47,'2025_06_30_110933_update_tags_table_for_translations',1);
INSERT INTO migrations VALUES(48,'2025_07_04_115212_add_missing_aliases_to_tags',1);
INSERT INTO migrations VALUES(49,'2025_07_18_181050_drop_pulse_tables',1);
INSERT INTO migrations VALUES(50,'2025_08_04_122953_add_sync_status_columns_to_documents_table',1);
INSERT INTO migrations VALUES(51,'2025_08_05_111557_remove_matter_related_tables_and_columns',1);
INSERT INTO migrations VALUES(52,'2025_08_05_125407_update_documents_summary_column_to_text',1);
INSERT INTO migrations VALUES(53,'2025_08_05_132222_remove_doing_related_tables_and_columns',1);
INSERT INTO migrations VALUES(54,'2025_08_06_163308_drop_goal_related_tables',1);
INSERT INTO migrations VALUES(55,'2025_08_06_220000_update_categories_table_for_translations',1);
INSERT INTO migrations VALUES(56,'2025_08_08_000000_create_institution_check_ins_table',1);
INSERT INTO migrations VALUES(57,'2025_08_08_015222_remove_state_change_notification_records',1);
INSERT INTO migrations VALUES(58,'2025_08_09_215917_add_order_to_agenda_items_table',1);
INSERT INTO migrations VALUES(59,'2025_11_05_192559_create_problems_table',1);
INSERT INTO migrations VALUES(60,'2025_11_05_192608_create_problem_categories_table',1);
INSERT INTO migrations VALUES(61,'2025_11_05_192629_create_problem_problem_category_table',1);
INSERT INTO migrations VALUES(62,'2025_11_17_200039_add_steps_taken_to_problems_table',1);
INSERT INTO migrations VALUES(63,'2025_11_17_202133_create_institution_problem_table',1);
INSERT INTO migrations VALUES(66,'2025_12_07_062639_add_start_time_index_to_meetings_table',1);
INSERT INTO migrations VALUES(68,'2025_12_09_152637_add_extra_attributes_and_periodicity_columns',1);
INSERT INTO migrations VALUES(69,'2025_12_09_180000_add_tutorial_progress_and_remove_changelog',1);
INSERT INTO migrations VALUES(70,'2025_12_10_045517_remove_tasks_with_doing_taskable_type',1);
INSERT INTO migrations VALUES(71,'2025_12_10_214007_add_scope_to_relationshipables_table',1);
INSERT INTO migrations VALUES(72,'2025_12_13_035346_create_fileable_files_table',1);
INSERT INTO migrations VALUES(73,'2025_12_20_010658_add_bidirectional_to_relationshipables_table',1);
INSERT INTO migrations VALUES(74,'2025_12_20_120000_add_brought_by_students_to_agenda_items_table',1);
INSERT INTO migrations VALUES(76,'2026_01_11_220145_add_main_image_to_calendar_table',1);
INSERT INTO migrations VALUES(77,'2026_01_11_220233_backfill_main_image_from_media_in_calendar',1);
INSERT INTO migrations VALUES(78,'2026_01_13_231102_create_push_subscriptions_table',1);
INSERT INTO migrations VALUES(79,'2026_01_14_204005_add_notification_preferences_to_users_table',1);
INSERT INTO migrations VALUES(80,'2026_01_14_204027_create_notification_digest_queue_table',1);
INSERT INTO migrations VALUES(81,'2026_01_14_210838_clear_legacy_notifications_for_fresh_start',1);
INSERT INTO migrations VALUES(82,'2026_01_15_102031_add_device_name_to_push_subscriptions_table',1);
INSERT INTO migrations VALUES(83,'2026_01_15_154825_create_approvals_table',1);
INSERT INTO migrations VALUES(84,'2026_01_15_155011_add_action_type_to_tasks_table',1);
INSERT INTO migrations VALUES(85,'2026_01_15_160000_migrate_comment_decisions_to_approvals',1);
INSERT INTO migrations VALUES(86,'2026_01_15_184453_add_metadata_to_tasks_table',1);
INSERT INTO migrations VALUES(88,'2026_01_18_160043_create_institution_follows_table',1);
INSERT INTO migrations VALUES(89,'2026_01_18_160052_create_institution_notification_mutes_table',1);
INSERT INTO migrations VALUES(90,'2026_01_18_181644_delete_all_tasks_for_repopulation',1);
INSERT INTO migrations VALUES(92,'2026_01_21_224626_add_type_column_to_meetings_table',1);
INSERT INTO migrations VALUES(93,'2026_01_23_221704_create_votes_table',1);
INSERT INTO migrations VALUES(94,'2026_01_23_221713_add_vote_fields_to_agenda_items_table',1);
INSERT INTO migrations VALUES(95,'2026_01_23_221734_migrate_agenda_item_votes_to_votes_table',1);
INSERT INTO migrations VALUES(96,'2026_01_23_221740_remove_vote_columns_from_agenda_items_table',1);
INSERT INTO migrations VALUES(97,'2026_01_28_122320_add_is_consensus_to_votes_table',1);
INSERT INTO migrations VALUES(98,'2026_02_13_074733_add_sharepoint_permission_id_to_documents_table',1);
INSERT INTO migrations VALUES(99,'2026_03_10_203441_create_text_box_submissions_table',1);
INSERT INTO migrations VALUES(100,'2026_03_12_190319_create_study_sets_table',1);
INSERT INTO migrations VALUES(101,'2026_04_06_014907_change_problems_title_to_text',1);
INSERT INTO migrations VALUES(102,'2026_05_06_215948_add_profile_photo_focal_point_to_users_table',1);
INSERT INTO migrations VALUES(103,'2026_05_06_215950_add_additional_photo_focal_point_to_dutiables_table',1);
INSERT INTO migrations VALUES(104,'2026_05_12_203258_add_via_dutiable_id_to_dutiables_table',1);
INSERT INTO migrations VALUES(105,'2026_05_12_203258_create_duty_tenant_table',1);
INSERT INTO migrations VALUES(106,'2026_05_12_203258_create_ex_officio_duties_table',1);
INSERT INTO migrations VALUES(107,'2026_05_13_120000_add_tenant_id_to_dutiables_table',1);
INSERT INTO migrations VALUES(108,'2026_05_19_000000_add_ui_preferences_to_users_table',1);
INSERT INTO migrations VALUES(109,'2026_06_01_171912_create_agenda_item_notes_table',1);
INSERT INTO migrations VALUES(110,'2026_06_02_000001_reshape_comments_table',1);
INSERT INTO migrations VALUES(111,'2026_06_02_000002_create_comment_reactions_table',1);
INSERT INTO migrations VALUES(112,'2026_06_02_000003_create_comment_poll_votes_table',1);
INSERT INTO migrations VALUES(113,'2026_06_07_000001_add_appointment_fields_to_institutions_and_duties',1);
INSERT INTO migrations VALUES(114,'2026_07_14_030052_increase_votes_title_length',1);
INSERT INTO migrations VALUES(115,'2026_07_26_193617_cleanup_forms_table',1);
INSERT INTO migrations VALUES(116,'2026_07_26_213454_remove_contacts_layout_from_institutions_table',1);
INSERT INTO migrations VALUES(117,'2026_07_27_005816_add_soft_deletes_to_content_tables',1);
INSERT INTO migrations VALUES(118,'2026_07_27_005817_remove_soft_deletes_from_internal_tables',1);
INSERT INTO migrations VALUES(119,'2026_07_27_033414_repair_dangling_other_lang_pointers',1);
INSERT INTO migrations VALUES(120,'2026_07_28_054446_add_show_table_of_contents_to_pages',1);
INSERT INTO migrations VALUES(121,'2026_07_28_124437_add_show_title_to_pages',1);
INSERT INTO migrations VALUES(122,'2026_07_28_140004_add_show_breadcrumbs_to_pages_table',1);
INSERT INTO migrations VALUES(123,'2026_07_28_140201_add_show_breadcrumbs_to_news_table',1);
INSERT INTO migrations VALUES(124,'2026_07_28_221836_add_link_url_to_documents_table',1);
INSERT INTO migrations VALUES(125,'2026_07_28_223349_drop_global_unique_index_from_news_permalink',1);
INSERT INTO migrations VALUES(126,'2026_08_01_190000_upgrade_activity_log_table_to_v5',1);
INSERT INTO migrations VALUES(127,'2026_08_02_090000_add_root_subject_to_activity_log',1);
INSERT INTO migrations VALUES(128,'2026_08_04_120000_activate_orphaned_inactive_navigation_links',1);
INSERT INTO migrations VALUES(129,'2026_08_07_144007_collapse_duplicate_active_dutiables',1);
INSERT INTO migrations VALUES(130,'2026_08_07_195243_drop_appointment_columns_from_duties_and_institutions',1);
INSERT INTO migrations VALUES(131,'2026_08_14_143351_drop_training_programme_and_membership_tables',1);
INSERT INTO migrations VALUES(132,'2026_08_14_211019_drop_seo_table',1);
INSERT INTO migrations VALUES(134,'2026_08_17_090000_store_morph_aliases_instead_of_class_names',1);
INSERT INTO migrations VALUES(137,'2026_08_19_150318_create_cadences_table',1);
INSERT INTO migrations VALUES(138,'2026_08_20_113036_add_hero_style_to_calendar_table',1);
INSERT INTO migrations VALUES(139,'2026_08_20_150000_seed_governance_scope_on_institution_types',1);
INSERT INTO migrations VALUES(140,'2026_08_20_151000_add_meeting_id_to_calendar_table',1);
INSERT INTO migrations VALUES(141,'2026_08_20_152000_add_meeting_id_to_documents_table',1);
INSERT INTO migrations VALUES(142,'2026_08_20_160000_add_end_time_to_agenda_items_table',1);
INSERT INTO migrations VALUES(143,'2026_08_21_100000_add_is_remote_to_calendar_table',1);
INSERT INTO migrations VALUES(144,'2026_08_21_145935_add_study_program_note_to_dutiables_table',1);
INSERT INTO migrations VALUES(145,'2026_08_21_150500_add_meeting_anchors_to_cadences_table',1);
INSERT INTO migrations VALUES(146,'2026_08_29_100000_create_institution_administrators_table',1);
INSERT INTO migrations VALUES(147,'2026_08_30_202714_clear_blank_agenda_item_note_html',1);
INSERT INTO migrations VALUES(148,'2026_09_02_100000_make_meeting_content_translatable',1);
INSERT INTO migrations VALUES(149,'2026_09_03_095408_drop_superseded_presentation_settings',1);
INSERT INTO migrations VALUES(150,'2026_09_03_104936_collapse_block_link_navigation_type',1);
INSERT INTO migrations VALUES(151,'2026_09_03_151450_drop_news_layout_column',1);
INSERT INTO migrations VALUES(152,'2026_09_04_005000_make_banner_image_url_nullable',1);
INSERT INTO migrations VALUES(153,'2026_09_04_130000_collapse_section_chrome_into_band_presentation',1);
INSERT INTO migrations VALUES(154,'2026_09_05_161301_add_main_image_focal_point_to_calendar_table',1);
INSERT INTO migrations VALUES(155,'2026_09_06_113321_add_institution_list_to_pkp_pages',1);
INSERT INTO migrations VALUES(157,'2026_09_06_220756_add_image_focal_point_to_institutions_table',1);
INSERT INTO migrations VALUES(158,'2026_09_07_012424_increase_push_subscriptions_endpoint_length',1);
INSERT INTO migrations VALUES(159,'2026_09_07_025225_add_working_hours_to_institutions_table',1);
INSERT INTO migrations VALUES(160,'2026_09_07_031433_create_tenant_homepage_contents_table',1);
INSERT INTO migrations VALUES(161,'2026_09_08_184035_create_public_urls_table',1);
INSERT INTO migrations VALUES(162,'2026_09_08_184036_add_option_source_to_form_fields_table',1);
INSERT INTO migrations VALUES(163,'2026_09_08_200000_add_permalink_to_calendar_table',1);
INSERT INTO migrations VALUES(164,'2026_09_09_124357_widen_news_and_pages_permalink_columns',1);
INSERT INTO migrations VALUES(165,'2026_09_10_135620_create_support_services_table',1);
INSERT INTO migrations VALUES(166,'2026_09_10_135622_create_support_request_types_table',1);
INSERT INTO migrations VALUES(167,'2026_09_10_135624_create_support_request_areas_table',1);
INSERT INTO migrations VALUES(168,'2026_09_10_135627_create_support_requests_table',1);
INSERT INTO migrations VALUES(169,'2026_09_10_135630_seed_support_request_taxonomy',1);
INSERT INTO migrations VALUES(170,'2026_09_14_231826_drop_main_image_from_calendar_table',1);
INSERT INTO migrations VALUES(171,'2026_09_15_090000_add_topic_flag_to_tags_table',1);
INSERT INTO migrations VALUES(172,'2026_09_15_090100_create_taggables_table',1);
INSERT INTO migrations VALUES(173,'2026_09_15_090200_seed_topic_tags',1);
INSERT INTO migrations VALUES(174,'2026_09_15_100000_create_event_types_table',1);
INSERT INTO migrations VALUES(175,'2026_09_15_100100_add_event_type_id_to_calendar_table',1);
INSERT INTO migrations VALUES(176,'2026_09_15_100200_seed_event_types',1);
INSERT INTO migrations VALUES(177,'2026_09_15_120000_add_hierarchy_to_pages_table',1);
INSERT INTO migrations VALUES(178,'2026_09_15_130000_retire_categories_table',1);
INSERT INTO migrations VALUES(179,'2026_09_18_100000_repair_recently_visited_admin_routes',1);
INSERT INTO migrations VALUES(180,'2026_09_18_100100_rename_institution_administrators_to_secretaries',1);
INSERT INTO migrations VALUES(181,'2026_09_18_100200_rename_resource_manager_roles',1);
INSERT INTO migrations VALUES(182,'2026_09_18_164415_add_reversion_fields_to_approvals_table',1);
INSERT INTO migrations VALUES(183,'2026_09_19_141056_add_context_to_support_requests_table',1);
INSERT INTO migrations VALUES(184,'2026_09_19_150000_create_daily_device_metrics_table',1);
INSERT INTO migrations VALUES(185,'2026_09_23_200120_drop_publish_time_from_pages_table',1);
INSERT INTO migrations VALUES(186,'2026_09_24_151159_create_reservation_drafts_table',1);
INSERT INTO migrations VALUES(187,'2026_09_25_212828_move_calendar_video_url_into_description',1);
INSERT INTO migrations VALUES(188,'2026_09_25_214723_add_notification_id_to_notification_digest_queue_table',1);
INSERT INTO migrations VALUES(189,'2026_09_27_111500_drop_deleted_at_from_reservations_table',1);
INSERT INTO migrations VALUES(190,'2026_09_27_231632_create_agenda_item_problem_table',1);
INSERT INTO migrations VALUES(191,'2026_09_28_090000_create_duty_responsibilities_table',1);
INSERT INTO migrations VALUES(193,'2026_09_28_160000_replace_comment_soft_deletes_with_erasure',1);
INSERT INTO migrations VALUES(194,'2026_09_28_170000_create_goals_experiment_tables',1);
INSERT INTO migrations VALUES(195,'2026_09_30_114423_add_goals_enabled_to_tenants_table',1);
INSERT INTO migrations VALUES(196,'2026_10_01_023902_create_content_editor_drafts_table',1);
INSERT INTO migrations VALUES(197,'2026_10_01_223412_split_institution_and_duty_types',1);
INSERT INTO migrations VALUES(198,'2026_10_03_120000_add_privacy_to_agenda_items_table',1);
INSERT INTO migrations VALUES(199,'2026_10_03_164500_add_public_link_permission_id_to_fileable_files_table',1);
INSERT INTO migrations VALUES(200,'2026_10_03_164501_drop_legacy_sharepoint_files',1);
INSERT INTO migrations VALUES(201,'2026_10_03_184230_create_institution_activity_requests_table',1);
INSERT INTO migrations VALUES(202,'2026_10_03_190000_add_campaigns_to_institution_activity_requests',1);
INSERT INTO migrations VALUES(204,'2026_10_06_192745_create_support_request_user_table',1);
INSERT INTO migrations VALUES(205,'2026_10_06_220103_add_publication_status_to_documents_table',1);
INSERT INTO migrations VALUES(207,'2026_10_06_235052_create_sharepoint_folders_table',1);
INSERT INTO migrations VALUES(209,'2026_10_07_170600_remove_institution_notification_mutes_table',1);
INSERT INTO migrations VALUES(210,'2026_10_07_200000_replace_relationships_with_institution_links',1);
INSERT INTO migrations VALUES(211,'2026_10_08_100000_create_pending_uploads_table',1);
INSERT INTO migrations VALUES(212,'2026_10_08_100050_drop_news_image_default',1);
INSERT INTO migrations VALUES(213,'2026_10_15_012143_make_users_email_nullable',1);
INSERT INTO migrations VALUES(214,'2026_10_15_012144_add_is_active_to_duties_table',1);
INSERT INTO migrations VALUES(215,'2026_10_15_012145_create_duty_names_table',1);
INSERT INTO migrations VALUES(216,'2026_10_15_012146_create_duty_successions_table',1);
INSERT INTO migrations VALUES(217,'2026_10_16_133332_create_mailing_lists_tables',1);
INSERT INTO migrations VALUES(218,'2026_10_16_162000_harden_mailing_list_archives_and_permissions',1);
INSERT INTO migrations VALUES(219,'2026_10_16_173412_add_ended_by_institution_deactivation_to_dutiables',1);
INSERT INTO migrations VALUES(220,'2026_10_17_183330_create_job_batches_table',1);
INSERT INTO migrations VALUES(221,'2026_10_18_120000_create_rep_metric_snapshots_table',1);
INSERT INTO migrations VALUES(222,'2026_10_18_170919_drop_name_was_changed_from_users_table',1);
INSERT INTO migrations VALUES(223,'2026_10_18_183729_replace_cross_tenant_with_scope_on_institution_type_links',1);
INSERT INTO migrations VALUES(224,'2026_10_19_145810_widen_public_urls_urlable_id_for_ulid_owners',1);
INSERT INTO migrations VALUES(225,'2026_10_19_145812_add_unique_index_to_institutions_alias',1);
INSERT INTO migrations VALUES(226,'2026_10_19_192000_drop_legacy_image_columns',1);
INSERT INTO migrations VALUES(227,'2026_10_19_200000_create_missing_catalog_permissions',1);
INSERT INTO migrations VALUES(228,'2026_10_19_200100_drop_unheld_orphan_permissions',1);
INSERT INTO migrations VALUES(229,'2026_10_19_210000_create_responsibility_grants_table',1);
INSERT INTO migrations VALUES(233,'2026_10_20_120000_create_institution_status_snapshots_table',1);
INSERT INTO migrations VALUES(234,'2026_10_20_130000_scope_rep_statistics_snapshots',1);
INSERT INTO migrations VALUES(237,'2026_10_25_153106_make_duty_places_to_occupy_informational',1);
INSERT INTO migrations VALUES(238,'2026_10_27_120000_add_effective_on_to_duty_successions_table',1);
INSERT INTO migrations VALUES(239,'2026_10_27_193000_drop_slug_from_duty_types_table',1);
INSERT INTO migrations VALUES(240,'2026_10_27_211849_add_timestamps_to_tenants_table',1);
INSERT INTO migrations VALUES(241,'2026_10_27_233932_add_cancelled_at_to_tasks_table',1);
INSERT INTO migrations VALUES(243,'2026_10_28_190000_add_assignment_origin_to_dutiables',1);
INSERT INTO migrations VALUES(244,'2026_11_03_014052_add_meeting_kind_to_institutions_table',1);
INSERT INTO migrations VALUES(245,'2026_11_03_014304_refresh_generated_meeting_titles',1);
INSERT INTO migrations VALUES(246,'2026_11_05_000000_reset_successful_document_sync_attempts',1);
INSERT INTO migrations VALUES(247,'2026_11_06_000000_sanitize_content_part_html_fields',1);
INSERT INTO migrations VALUES(248,'2026_11_06_120000_move_meeting_kind_to_meetings',1);
INSERT INTO migrations VALUES(249,'2026_11_06_163631_create_user_microsoft_identities_table',1);
INSERT INTO migrations VALUES(250,'2026_11_08_150416_add_version_to_agenda_item_notes_table',1);
INSERT INTO migrations VALUES(251,'2026_11_09_100000_create_learning_tables',1);
INSERT INTO migrations VALUES(252,'2026_11_09_100100_seed_learning_system_steps',1);
INSERT INTO migrations VALUES(253,'2026_11_11_120000_add_topics_and_author_duty_to_comments_table',1);
INSERT INTO migrations VALUES(254,'2026_11_11_130000_add_thumbnail_columns_to_documents_table',1);
INSERT INTO migrations VALUES(257,'2026_11_12_120000_create_tree_ornaments_tables',1);
INSERT INTO migrations VALUES(258,'2026_11_13_120000_create_advent_calendar_tables',1);
INSERT INTO migrations VALUES(259,'2026_11_13_211018_remove_preference_noise_from_user_activity_log',1);
INSERT INTO migrations VALUES(260,'2026_11_13_211019_stop_users_updated_at_following_logins',1);
INSERT INTO migrations VALUES(261,'2026_11_13_220000_add_url_checks_to_knowledge_item_sources',1);
INSERT INTO migrations VALUES(262,'2026_11_14_120000_create_knowledge_item_structure_nodes_table',1);
INSERT INTO migrations VALUES(263,'2026_11_21_000000_add_performance_indexes',1);
INSERT INTO migrations VALUES(264,'2026_11_21_000000_sanitize_tag_descriptions',1);
INSERT INTO migrations VALUES(265,'2026_11_24_000000_create_emblems_table',1);
INSERT INTO migrations VALUES(266,'2026_11_24_000100_seed_season_emblems',1);
INSERT INTO migrations VALUES(267,'2026_11_30_003103_backfill_missing_news_publish_times',1);
INSERT INTO migrations VALUES(268,'2026_11_30_190000_rename_mf_emblem',1);
INSERT INTO migrations VALUES(270,'2026_12_03_120000_create_reservation_merge_redirects',1);
INSERT INTO migrations VALUES(271,'2026_12_04_014502_add_short_name_to_institution_types_table',1);
INSERT INTO migrations VALUES(272,'2026_12_07_120000_add_template_to_agenda_items_table',1);
INSERT INTO migrations VALUES(273,'2026_12_07_120100_seed_agenda_templates_on_institution_types',1);
INSERT INTO migrations VALUES(274,'2026_12_11_000001_unique_notification_digest_recipients',1);
INSERT INTO migrations VALUES(275,'2026_12_11_000002_create_notification_deliveries_table',1);
INSERT INTO migrations VALUES(276,'2026_12_11_120000_add_sync_recovery_to_mailing_lists_table',1);
INSERT INTO migrations VALUES(277,'2026_12_14_000000_index_dutiables_end_date',1);
INSERT INTO migrations VALUES(279,'2026_12_22_000100_add_languages_to_study_programs_and_dutiables',1);
INSERT INTO migrations VALUES(280,'2026_12_22_000200_merge_mentor_duty_type',1);
INSERT INTO migrations VALUES(281,'2026_12_22_000300_add_import_fields_to_study_programs',1);
INSERT INTO migrations VALUES(283,'2026_12_22_000500_add_programmes_and_levels_to_dutiables',1);
INSERT INTO migrations VALUES(284,'2026_12_22_000600_preserve_approvals_after_user_deletion',1);
INSERT INTO migrations VALUES(286,'2026_12_23_000000_create_institution_study_program_table',1);
INSERT INTO migrations VALUES(287,'2026_12_23_000100_add_user_id_to_mailing_list_exclusions',1);
INSERT INTO migrations VALUES(288,'2026_12_24_000000_merge_navigation_item_types',1);
INSERT INTO migrations VALUES(289,'2026_12_24_000100_escape_plain_text_highlights',1);
INSERT INTO migrations VALUES(290,'2026_12_24_000200_replace_focused_page_layout',1);
INSERT INTO migrations VALUES(291,'2026_12_25_000000_replace_seasonal_weather_preference',1);
INSERT INTO migrations VALUES(292,'2026_12_25_000100_add_passes_to_institution_links',1);
INSERT INTO migrations VALUES(293,'2026_12_25_000200_seed_staff_evaluation_passes',1);
INSERT INTO migrations VALUES(294,'2026_12_25_000300_create_agenda_item_handoffs_table',1);
INSERT INTO migrations VALUES(295,'2026_12_25_000400_add_confirmation_to_agenda_items',1);
INSERT INTO migrations VALUES(296,'2026_12_26_000000_drop_legacy_type_and_responsibility_tables',2);
