# Asset provenance

- `public/assets/images/dong-son.png`: exported decorative drum fill from the existing Vizo Figma file, node 17:12, on 2026-12-03. The source is the user's existing artwork. It is presented using a blue surface and CSS luminosity blending. No AI generation or ownership claim was added.
- `public/assets/fonts/vizo-*.ttf`: self-hosted Inter 400/600/700 and Playfair Display 600 recovered from the previously approved Vizo HTML. Open font license text is in FONT-LICENSES.txt.
- Bootstrap, Chart.js, SweetAlert2, jQuery and DataTables: pinned npm dependencies, copied into `public/assets/vendor` by scripts/vendor.mjs. Preserve upstream licenses in THIRD_PARTY_LICENSES.txt.
- Example users, classes and questions: synthetic test material. The existing SQL seed demonstrates the workflow; it is not a validated curriculum or a sourced examination bank.
- No generated raster images are shipped. Browser/Figma screenshots are internal QA evidence and are excluded from the runnable source package.
