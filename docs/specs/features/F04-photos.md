# F04 — Photo upload (3 categories)

Status: Spec · Phase: 1 · Effort: 2 d · Depends on: F01

## Why
Photos are the evidence behind every install decision. Today they sit on engineers' personal phones
(privacy risk) and only some reach the report. Compression keeps uploads fast on mobile data and
storage small on shared hosting.

## Scope
- In: Site Photos / Installation Location Photos / Annotated Installation Photos; multiple files each;
  camera or gallery; client-side resize; caption; unit label; delete before final.
- Out: in-app drawing (F09 — until then engineers annotate with the phone's markup tool and upload
  into "Annotated"); video (F08).

## Design notes
- `<input type="file" accept="image/*" multiple>`; JS resizes to max 1600 px long edge, JPEG q≈0.75
  (canvas) → typically 200–400 KB. Upload one file per request with a progress bar (avoids
  post_max_size limits; retry on failure).
- Server: check size ≤ config `max_upload_mb`, verify real image via `getimagesize`, re-encode with GD
  (strips EXIF incl. GPS), random file name, store under `storage/photos/{inspection_id}/`.
- Serve via `public/photo.php?id=` after auth check (never a direct URL).
- Limits: ≤15 photos per category per inspection (configurable). Minimum 1 Site + 1 Location photo
  required before final submit.

## Acceptance criteria
- AC-1 A 6 MB phone photo uploads as ≤600 KB and shows a thumbnail with caption field.
- AC-2 A renamed .txt/.php file as .jpg is rejected.
- AC-3 Photos are not reachable by guessing a URL; logged-out request to photo.php → 403.
- AC-4 Final submit is blocked until ≥1 Site and ≥1 Installation Location photo exist.
- AC-5 Photos display in upload order with captions; unit label shown when units > 1.

## Data
`photos` table (migration 001).

## Files touched
`public/api/photo_upload.php` · `public/photo.php` · `app/lib/images.php` · `public/assets/photos.js` ·
`public/inspection.php` (section 5)
