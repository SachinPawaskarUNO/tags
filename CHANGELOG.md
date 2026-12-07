# Release Notes

## [Unreleased](https://github.com/spawaskar/tags/compare/v0.1.0...1.x)

- The tag manager page has a model dropdown that filters the tags, next to the search and Unused only.
- Tag chips have a 1px border in the chip's text color at 12% opacity.
- The tag manager page's Delete button is now a red trash icon, and a pencil icon next to it opens an Edit tag popup for a tag's name, description, color, and icon. Editing is a new `tags.manager.update` route (`PATCH`), and each tag the page gets has an `updateUrl`.
- `TagCreateDialog` can edit a tag: give it a `tag`, and it emits `update` on Save.


## [v0.1.0](https://github.com/spawaskar/tags/compare/...v0.1.0) - 202x-xx-xx

Initial pre-release.
