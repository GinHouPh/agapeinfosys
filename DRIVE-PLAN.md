# Agape Infosys — Drive Module Architecture & Implementation Plan

> **Source Reference:** Adopted from `D:\repos\Frappe\drive` (Frappe Drive) and tailored to Agape Infosys's Laravel 13 + PHP 8.3 + Blade + Tailwind CSS v4 + vanilla JS stack.

---

## 1. Architectural Alignment & Non-Negotiables

Before writing any code, every phase of this module follows the project's established rules (see `ROADMAP.md` and `AGENTS.md`):

- **Stack:** Laravel `^13.17` on PHP 8.3, SQLite/MySQL/Postgres compatible migrations, Tailwind CSS v4, Vite 8, PHPUnit 12.
- **No new runtime npm dependencies:** All interactive UI (file explorer, drag-and-drop uploads, grid/list toggle, context menus, preview modal, rich-text/Markdown document editor) is built in **vanilla JS + Blade + Tailwind v4**.
- **Security & RBAC:**
  - `users.is_admin` remains the superuser bypass.
  - Admin Drive routes use `EnsureUserIsAdmin` + granular `drive.*` permissions via the existing RBAC `EnsurePermission` middleware.
  - All file storage uses private `local` (or configured S3) disk—never directly exposed under `public/`. Downloads, previews, and media streams go through authorized controller endpoints.
- **Verification per phase:**
  - `vendor/bin/pint --dirty --format agent`
  - `npm run build`
  - `php artisan test --compact`

---

## 2. Frappe Drive → Laravel Feature Mapping

| Frappe Drive Concept | Agape Infosys Equivalent | Notes |
| --- | --- | --- |
| `Drive Team` / `Drive Team Member` | `DriveTeam` / `DriveTeamMember` | Personal workspace per user + shared team workspaces with `storage_used_bytes` and `quota_bytes`. |
| `File` (Folder / File / Link / Doc) | `DriveItem` | Unified hierarchical entity (`folder`, `file`, `document`, `link`) with `parent_id`, `path`, `mime_type`, `size_bytes`, `is_trashed`. |
| `Drive Permission` | `DrivePermission` | Per-item ACL (`can_read`, `can_comment`, `can_write`, `can_upload`, `can_share`) for users or teams, inherited down folder trees. |
| `Drive Token` (Public Share) | `DriveShareLink` | Tokenized public/external links (`/drive/s/{token}`) with optional expiry, password protection, and download/view limits. |
| `Drive Favourite` | `DriveFavourite` | Per-user starred/pinned `DriveItem` pivot. |
| Recent visits (`track_visit`) | `DriveRecent` | Per-user last-opened timestamps for quick "Recents" view. |
| `Drive Entity Activity Log` | `DriveActivityLog` | Immutable audit log (`create`, `upload`, `rename`, `move`, `edit`, `comment`, `share_add`, `share_edit`, `share_remove`, `trash`, `restore`, `delete`). |
| Writer (TipTap + Yjs + Versions) | `DriveDocument` + `DriveDocumentRevision` + `DriveComment` | Built-in vanilla-JS rich-text/Markdown editor with manual & auto-save version snapshots + threaded comments/resolve. |
| Frappe Doc Attachments | `DriveCrmLink` (polymorphic / nullable FKs) | Links Drive files/folders to CRM Companies, Projects, Deals, and Contracts. |

---

## 3. Target Database Schema (7 Migrations)

### 3.1 `drive_teams` & `drive_team_members`
- `drive_teams`: `id`, `name`, `slug` (unique), `owner_id` (FK `users`), `is_personal` (bool, default false), `is_public` (bool, default false), `storage_used_bytes` (unsignedBigInteger, default 0), `quota_bytes` (unsignedBigInteger, default 5368709120 — 5 GB), `icon` (nullable string), `timestamps`.
- `drive_team_members`: `id`, `drive_team_id` (FK), `user_id` (FK), `role` (`owner`, `admin`, `member`, `viewer`), `timestamps`. Unique `(drive_team_id, user_id)`.

### 3.2 `drive_items`
- `id`, `uuid` (unique, used in URLs/share references)
- `drive_team_id` (FK `drive_teams`)
- `parent_id` (nullable self-FK `drive_items`)
- `owner_id` (FK `users`)
- `type` (`folder`, `file`, `document`, `link`)
- `name` (string), `slug` (nullable string)
- `mime_type` (nullable string), `extension` (nullable string), `size_bytes` (unsignedBigInteger, default 0)
- `storage_disk` (string, default `local`), `storage_path` (nullable string), `thumbnail_path` (nullable string)
- `external_url` (nullable string, for `link` type)
- `is_trashed` (bool, default false), `trashed_at` (nullable timestamp), `trashed_by` (nullable FK `users`)
- `last_accessed_at` (nullable timestamp)
- `timestamps`, `softDeletes`
- Indexes on `(drive_team_id, parent_id, is_trashed)` and `(owner_id, is_trashed)`.

### 3.3 `drive_permissions` & `drive_share_links`
- `drive_permissions`:
  - `id`, `drive_item_id` (FK `drive_items`), `user_id` (nullable FK `users`), `drive_team_id` (nullable FK `drive_teams`), `granted_by` (FK `users`)
  - `can_read` (bool), `can_comment` (bool), `can_write` (bool), `can_upload` (bool), `can_share` (bool)
  - `timestamps`
- `drive_share_links`:
  - `id`, `drive_item_id` (FK `drive_items`), `created_by` (FK `users`)
  - `token` (unique string 64), `access_level` (`view`, `download`, `comment`, `edit`)
  - `password_hash` (nullable string), `expires_at` (nullable timestamp), `is_active` (bool, default true)
  - `view_count` (unsignedInteger, default 0), `download_count` (unsignedInteger, default 0)
  - `timestamps`

### 3.4 `drive_favourites` & `drive_recents`
- `drive_favourites`: `id`, `user_id` (FK), `drive_item_id` (FK), `created_at`. Unique `(user_id, drive_item_id)`.
- `drive_recents`: `id`, `user_id` (FK), `drive_item_id` (FK), `opened_at`. Unique `(user_id, drive_item_id)`.

### 3.5 `drive_documents` & `drive_document_revisions`
- `drive_documents`: `id`, `drive_item_id` (unique FK `drive_items`), `format` (`html`, `markdown`), `content` (longText), `word_count` (unsignedInteger, default 0), `last_edited_by` (nullable FK `users`), `timestamps`.
- `drive_document_revisions`: `id`, `drive_document_id` (FK `drive_documents`), `version_number` (unsignedInteger), `title` (nullable string — for named/manual checkpoints), `content` (longText), `is_manual` (bool, default false), `created_by` (FK `users`), `created_at`.

### 3.6 `drive_comments` & `drive_activity_logs`
- `drive_comments`: `id`, `drive_item_id` (FK), `user_id` (FK), `parent_id` (nullable self-FK for replies), `body` (text), `anchor` (nullable json — optional selection/page metadata), `resolved_at` (nullable timestamp), `resolved_by` (nullable FK `users`), `timestamps`.
- `drive_activity_logs`: `id`, `drive_item_id` (FK), `user_id` (nullable FK), `action` (string), `old_value` (nullable string), `new_value` (nullable string), `metadata` (nullable json), `created_at`.

### 3.7 `drive_crm_links`
- `id`, `drive_item_id` (FK `drive_items`), `linkable_type` (string: `CrmCompany`, `CrmProject`, `CrmDeal`, `CrmContract`), `linkable_id` (unsignedBigInteger), `linked_by` (FK `users`), `created_at`.
- Index on `(linkable_type, linkable_id)` and unique `(drive_item_id, linkable_type, linkable_id)`.

---

## 4. Application Services & Controllers

### 4.1 Core Services (`app/Services/Drive/`)
1. `DriveStorageService`:
   - Resolves or provisions a user's personal `DriveTeam` on first visit.
   - Handles single, multi-file, and folder-hierarchy uploads (`ensurePath`), computes unique collision-safe names, generates image thumbnails (GD), updates `storage_used_bytes`, and enforces `quota_bytes`.
   - Streams downloads, HTTP Range video/audio streaming, and on-the-fly `ZipArchive` folder/multi-select downloads.
2. `DrivePermissionService`:
   - Effective permission resolution: Owner / System Admin > Direct `DrivePermission` > Inherited ancestor folder `DrivePermission` > Team membership role (`DriveTeamMember`) > Public team (`is_public`).
   - Helper methods: `canRead(User, DriveItem)`, `canWrite(...)`, `canUpload(...)`, `canShare(...)`, `canComment(...)`.
3. `DriveDocumentService`:
   - Creates/updates `DriveDocument`, maintains `DriveDocumentRevision` (auto-snapshot on significant edits or interval + manual named checkpoints), and restores prior revisions.
4. `DriveActivityService`:
   - Records `DriveActivityLog` entries for all mutations and sharing changes.

### 4.2 HTTP Controllers
- **Admin (`app/Http/Controllers/Admin/Drive/`):**
  - `DriveController` — Personal Drive, Shared with Me, Favourites, Recents, Trash, Global Search, Folder navigation.
  - `DriveItemController` — Upload, create folder, create link, rename, move, copy, trash/restore, permanent delete, preview, download, ZIP download.
  - `DriveShareController` — Manage user/team permissions & public `DriveShareLink` tokens.
  - `DriveDocumentController` — Built-in rich-text/Markdown editor, autosave, manual checkpoints, revision history & restore, comments/resolve.
  - `DriveTeamController` — Create/manage shared teams, members, and storage quotas.
- **Client Portal (`app/Http/Controllers/Dashboard/DrivePortalController.php`):**
  - `/dashboard/drive` — Client's "Shared with Me" + CRM Project/Company folders, preview, download, upload (when `can_upload` is granted), and comments.
- **Public Share (`app/Http/Controllers/DrivePublicShareController.php`):**
  - `/drive/s/{token}` — Password prompt (if set), expiry/active validation, folder browsing (if a folder is shared), file preview, and download.

---

## 5. UI & Navigation Integration

### 5.1 Admin Workspace (`resources/views/layouts/admin.blade.php`)
Add a **Drive** category to the admin navigation bar & sub-sidebar:
- **My Drive** (`admin.drive.index`)
- **Shared with Me** (`admin.drive.shared`)
- **Teams** (`admin.drive.teams.index`)
- **Favourites** (`admin.drive.favourites`)
- **Recents** (`admin.drive.recents`)
- **Trash** (`admin.drive.trash`)

### 5.2 Client Portal (`resources/views/dashboard/`)
Add a **Drive** navigation item to the client dashboard alongside CRM (`quotations`, `invoices`, `projects`, `tickets`), scoped strictly to items shared with the authenticated client or linked to their CRM company/projects.

### 5.3 Vanilla JS Interactive Capabilities (`resources/js/drive.js`)
- Drag-and-drop file & folder upload queue with progress bars.
- Grid / List view switcher (persisted in `localStorage`).
- Multi-select checkboxes + floating bulk action bar (Download ZIP, Move, Trash, Favourite).
- Inline rename, Move-to-folder modal, Share & Public Link modal, Activity & Info side drawer.
- Built-in Document Editor with formatting toolbar (headings, bold/italic, lists, code, links, tables), autosave indicator, and revision comparison drawer.

---

## 6. Phased Implementation Plan

### Phase 1 — Schema, Models, Storage & Permission Core
- Create the 7 migrations, Eloquent models (`DriveTeam`, `DriveTeamMember`, `DriveItem`, `DrivePermission`, `DriveShareLink`, `DriveFavourite`, `DriveRecent`, `DriveDocument`, `DriveDocumentRevision`, `DriveComment`, `DriveActivityLog`, `DriveCrmLink`), enums (`DriveItemType`, `DriveTeamRole`, `DriveShareAccess`), and factories.
- Implement `DriveStorageService`, `DrivePermissionService`, and `DriveActivityService`.
- Seed `drive.*` RBAC permissions (`drive.access`, `drive.teams.manage`, `drive.quotas.manage`).
- **Tests:** Unit & feature tests for quota enforcement, folder tree inheritance, and permission resolution.

### Phase 2 — Admin Drive File Manager & Operations
- Build `DriveController`, `DriveItemController`, `DriveTeamController`.
- Implement routes under `/admin/drive/*`, admin navigation integration, and Blade views (`index`, `folder`, `shared`, `favourites`, `recents`, `trash`, `teams`).
- Implement `resources/js/drive.js` for drag-drop uploads, grid/list toggle, bulk ZIP download, move/rename modals, and file preview modal (images, PDF, video/audio stream, text/CSV).
- **Tests:** Feature tests for upload, folder creation, move, rename, trash/restore, purge, search, ZIP download, and quota rejection.

### Phase 3 — Sharing, Teams & Public Share Links
- Build `DriveShareController` and `DrivePublicShareController`.
- Implement user/team sharing modal, inherited vs direct permissions, and `/drive/s/{token}` public share pages (with expiry + optional password gate).
- **Tests:** Feature tests for user/team ACLs, unauthorized access denial (403), public link expiry, password verification, and view/download counters.

### Phase 4 — Built-in Document Editor (Writer), Revisions & Comments
- Build `DriveDocumentController` and `DriveDocumentService`.
- Create the vanilla-JS rich-text/Markdown editor view with autosave, manual version checkpoints, revision history & restore, and threaded comments with resolve/reopen.
- **Tests:** Feature tests for document creation, autosave, manual checkpoints, revision restore, and comment permissions.

### Phase 5 — Client Portal Drive & CRM Integration
- Build `DrivePortalController` and `/dashboard/drive/*` views.
- Add `DriveCrmLink` UI panels on CRM Company, Project, Deal, and Contract detail pages (`admin.crm.*`) to attach/browse Drive items directly from CRM records.
- Add optional migration/bridge helper from legacy `CrmDocument` records if desired.
- **Tests:** Feature tests for client portal scoping (clients only see items shared with them or their CRM company/projects), client upload permissions, and CRM record linking.
