# Change Log

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Dependencies
- Upgrade Pinia and persisted-state plugin peer dependencies to v4; require Vue 3.5.11+, TypeScript 6.0.3+, and Vue Devtools API 8.2.1+.
- Upgrade Font Awesome Free packages to v7.

### Changed
- Use Font Awesome 7 CSS/webfonts for notification icons and migrate icon widths to v7 behavior.
- Add localized accessible names to icon-only theme controls.

## [6.1.0](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.6...6.1.0) - 2026-12-19

### Fixed
- Update admin detail-page URLs after changing a user's username or a group's or role's slug.
- Respect `site.registration.captcha` when rendering the registration CAPTCHA.

### Changed
- Updated role permission management to use a dedicated typed update API.
- Split admin user controls into dedicated forms and dialogs for profile details, group assignment, roles, passwords, account status, and email verification. Group assignment can be managed independently from user creation and profile edits.
- Expanded activity history across the dashboard, activity list, and user, group, role, and permission pages. Entries show translated descriptions, changed values, the acting user, timestamps, and IP addresses; detail-page feeds refresh after updates.
- Added each user's latest activity description to the admin user list.
- Split `UserActivateModal` into separate activation and email-verification dialogs.

### Added
- Add a button to generate a new CAPTCHA during registration. Refresh the CAPTCHA when registration validation or submission fails.

## [6.0.6](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.5...6.0.6) - 2026-12-13
- No changes.

## [6.0.5](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.4...6.0.5) - 2026-12-06
- No changes.

## [6.0.4](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.3...6.0.4) - 2026-12-03
- No changes.

## [6.0.3](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.2...6.0.3) - 2026-09-28
- No changes.

## [6.0.2](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.1...6.0.2) - 2026-08-02

### Fixed
- Updated the Vite library config to use `import.meta.dirname`.

### Changed
- Expanded frontend Vitest coverage to 100%.

## [6.0.1](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0...6.0.1) - 2026-06-28

### Changed
- Add CSV download functionality to the Sprunje tables UI.
- Allow Sprunjer table to set the default page size to "all" to display all rows in a single page.
- Replace `RoleManagePermissionModal` and `UserManageRolesModal` table with the Sprunje component.
- Improve Sprunje table overflow handling for better UI responsiveness.
- Add pagination "Jump to Page" feature to Sprunje tables, allowing users to quickly navigate to a specific page number.
- Improved Sprunje UI components for improved layout and responsiveness, especially on smaller screens.

## [6.0.0](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-rc.5...6.0.0) - 2026-06-12
- No changes.

## [6.0.0-rc.5](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-rc.4...6.0.0-rc.5) - 2026-06-03

### Changed
- Bump minimum Node.js engine requirement from `>= 18` to `>= 20`.

## [6.0.0-rc.4](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-rc.3...6.0.0-rc.4) - 2026-05-28
- No changes.

## [6.0.0-rc.3](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-rc.2...6.0.0-rc.3) - 2026-05-16

### Changed
- `NavBar`: replaced `uk-sticky` JS-driven wrapper with CSS `position: sticky` on the `<header>` element, eliminating the FOUC/layout reflow caused by UIkit's deferred placeholder insertion.

## [6.0.0-rc.2](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-rc.1...6.0.0-rc.2)
- No changes

## [6.0.0-rc.1](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-beta.8...6.0.0-rc.1)
- No changes

## [6.0.0-beta.8](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-beta.7...6.0.0-beta.8)
- Now ship built modules instead of source code
- Specify node engine version

## [6.0.0-beta.7](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-beta.6...6.0.0-beta.7)
- Add scroll-padding-top to prevent content from being hidden behind fixed headers when using anchor links
- Minor UI tweaks to sidebar components
- Renamed sidebar class
- CSS: Add webkit-font-smoothing
- Improved footer structure
- Add mobile navigation
- Renamed components : FooterContent -> UFFooter
- Added `SideBarUserCard` component

## [6.0.0-beta.6](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-beta.5...6.0.0-beta.6)
- Fix fontsource resources not being found when importing the main Less file in skeleton
- Change body font to Mulish
- Improved sidebar theming, enabling a light variant with a single variable
- Fix icon not all having `fixed-width` in sidebar

## [6.0.0-beta.5](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-beta.4...6.0.0-beta.5)
- Bump Vite and Axios versions 

## [6.0.0-beta.4](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-beta.3...6.0.0-beta.4)
- Add missing components from exports of Account and Admin pages

## [6.0.0-beta.3](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-beta.1...6.0.0-beta.2)
- Add missing index files references in `package.json`
- Add/fix type definition
- Cleanup `package.json` scripts & unused dev dependencies

## [6.0.0-beta.2](https://github.com/userfrosting/theme-pink-cupcake/compare/6.0.0-beta.1...6.0.0-beta.2)
- Update dependencies to version 6.0.0-beta across all packages

## 6.0.0-beta.1
First beta release of UserFrosting 6
