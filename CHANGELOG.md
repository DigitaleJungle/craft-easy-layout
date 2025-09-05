# Release Notes for Easy Layout

## 1.0.0-alpha.2 - 2025-08-19
- Cleaned up unused _settings.twig template

## 1.0.0-alpha.1 - 2025-08-19

- Easy Layout Meta

  - Goal: Storing layout data per entry
  - Settings: None
  - Behaviour:
    - Custom Json field
    - No multi-instance
    - (planned) layout values (x, y, w, h)
- Easy Layout Grid

  - Goal: Enhance the matrix field experience by allowing to resize and move cards. The data is then stored on the appriopriate metadata field
  - Fields: Select Metafield*, Entry Types*, minEntries, maxEntries, Enable versioning, New button label, Grid size*, Minimal width, Default width
  - Behaviour:
    - Extends the matrix field, only entry types that have the selected Metafield are allowed.
    - (Planned) Renders the cards of the selected entries in a gridstack element. Allowing to give resize and move the entries.

## 1.0.0

- Initial release
