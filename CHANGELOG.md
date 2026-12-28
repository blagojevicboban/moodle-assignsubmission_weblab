# Changelog

## 0.2.2 (2026122801), 2026-12-28

- Fixed: in the settings of an assignment the list of built-in exercises has a name for screen readers, and a click on its label opens it.

## 0.2.1 (2026122800), 2026-12-28

- Fixed: Reset after a saved submission goes back to the starting files of a built-in exercise, not to the saved ones.
- Fixed: a saved submission of a built-in exercise keeps the libraries, the fake API, the media and the read-only files of the exercise, in the editor and in the grader.

## 0.2.0 (2026122700), 2026-12-27

- Raised maximum submission payload size from 512 KB to 1 MB (matching filter_weblab multi-file sites) and show a clear error instead of saving an empty submission when exceeded.
- Improved assignment settings UI: grouped preset dropdown (all 74 filter_weblab presets), library pack checkboxes from filter_weblab, server-side JSON validation for custom starterconfig, and localised viewport labels.
- Added PHPUnit test suite and enabled PHPUnit in GitHub Actions CI.
- Raised maturity to beta and added repository source/tracker metadata.

## 0.1.0 (2026-12-15)

- First release: WebLab as an assignment submission type. Students build HTML, CSS and JavaScript pages with a live preview directly in the assignment.
- The teacher opens every submission in the Moodle grader next to the rubric and the feedback.
- Settings of the assignment: pick a preset, the libraries, the preview width and optional starter files in JSON.
- Backup and restore, the Privacy API (export and deletion), copy of a submission, remove and delete of an assignment.
- Strings in English, Serbian Latin and Serbian Cyrillic.
- Requires filter_weblab 2026120716.
