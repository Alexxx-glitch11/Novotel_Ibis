# Managed WebP Images Implementation Plan

> **For agentic workers:** Implement task by task in this workspace. Steps use checkbox syntax for tracking.

**Goal:** Let Admin and Manager manage hero, promotion/event-card, and outlet photos; convert accepted image uploads to WebP; remove old images in those scopes.

**Architecture:** Add one GD-backed service that converts validated image uploads and stores public WebP files. Reuse it from Admin and Manager controllers. Persist outlet image paths, render configured images on the customer homepage, and remove runtime hero fallbacks. A migration clears only legacy hero and outlet-content image references/files and adds the nullable outlet image path.

**Tech Stack:** Laravel 12, PHP 8.2+, GD WebP, Laravel Storage, Blade, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-03-webp-managed-images-design.md`

## Global Constraints

- Accept JPG, JPEG, PNG, and WebP uploads; store raster output as `.webp`.
- Preserve hero video files without conversion.
- Do not alter menu, logo, floor plan, avatar, or payment-proof images.
- Managers may edit images only for outlets allowed by `OutletAccess`.
- Do not delete outlet/content/reservation rows; clear only scoped image references.
- Display a branded placeholder until new media is uploaded.

## Review Focus

- Transparent PNG uploads retain alpha after conversion.
- Invalid or unsupported image data never creates an image record or orphan file.
- Replacing an image stores the new file before removing the old one.
- A manager cannot update an outlet outside their assigned scope.
- A configured first hero slide is available immediately; no-slide state has a placeholder.

---

### Task 1: Shared WebP conversion

**Files:** Create `app/Services/WebpImageStorage.php`; Test `tests/Feature/WebpImageStorageTest.php`.

- [ ] Write tests for PNG/JPEG/WebP conversion, WebP output extension, and failed decode cleanup.
- [ ] Run the focused test and confirm the missing service causes the expected failure.
- [ ] Implement GD decoding/encoding and disk storage with safe cleanup on exceptions.
- [ ] Run the focused test and confirm it passes.

### Task 2: Hero and promotion/event-card uploads

**Files:** Modify `app/Services/ReservationSettings.php`, `app/Http/Controllers/Admin/ContentController.php`, `app/Http/Controllers/Manager/OutletContentController.php`; Test relevant hero/content feature tests.

- [ ] Add failing coverage that image uploads store `.webp`, while video uploads keep their original extension/type.
- [ ] Run focused tests and confirm expected failures.
- [ ] Route hero and content-image storage through `WebpImageStorage`; preserve validation, audit, and replacement cleanup.
- [ ] Remove runtime fallback/auto-append of FE1–IK3 and render a placeholder when there are no active slides.
- [ ] Ensure the first configured image is the priority image and subsequent slides retain lazy loading.
- [ ] Run focused tests.

### Task 3: Outlet image persistence and role controls

**Files:** Create outlet image-path migration; Modify `app/Models/Outlet.php`, `app/Http/Controllers/Admin/MasterDataController.php`, `app/Http/Controllers/Manager/OutletController.php`, `routes/admin.php`, `routes/web.php`, and Admin/Manager outlet views; Test Admin and Manager outlet uploads/access.

- [ ] Add failing tests for Admin create/update image conversion and Manager assigned-outlet update.
- [ ] Run focused tests and confirm expected failures.
- [ ] Add nullable `image_path`, multipart upload controls, and `OutletAccess` checks for Manager uploads.
- [ ] Reuse `WebpImageStorage` and remove prior image only after the replacement is persisted.
- [ ] Run focused tests.

### Task 4: Customer homepage rendering and legacy-image removal

**Files:** Modify `routes/web.php`, `resources/views/home.blade.php`, and the cleanup migration; remove only verified legacy hero image assets; Test homepage configured-image/placeholder behavior and migration scope.

- [ ] Add failing coverage for database-driven outlet cards, configured hero first slide, and no-image placeholders.
- [ ] Run focused tests and confirm expected failures.
- [ ] Replace hard-coded outlet cards with outlet records and configured photo URLs.
- [ ] Clear legacy hero/outlet-content image references and delete only files in `hero-slides/`, `outlet-content/`, and known FE1–IK3 assets; retain unrelated files/rows.
- [ ] Run the relevant feature tests and the full project suite.
- [ ] Run PHP syntax checks and `git diff --check`.
