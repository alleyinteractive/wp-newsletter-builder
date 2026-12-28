# Changelog

All notable changes to `Newsletter Builder` will be documented in this file.

## 0.9.1 - 2026-12-28

- Only show draft newsletters on the front end to users who can edit them.
- The subscribe endpoint only accepts lists from signup forms rendered by the site, and no longer returns the email provider's response. Clear any full-page cache after updating, so cached signup forms are rendered again. Custom forms that post to the endpoint need to sign their list IDs with `WP_Newsletter_Builder\sign_list_id()`.
- Signing up no longer resubscribes people who unsubscribed (Campaign Monitor and Beehiiv).
- Sending a newsletter from a post now requires permission to publish posts. The Newsletter sidebar is hidden for users without it.
- Filter the content of newsletters created from posts the same way as post content.

## 0.9.0 - 2026-11-04

- Drop support for PHP 8.2
- Broad update to ensure the codebase passes `composer test` PHP checks
- Add tests for newsletter settings block components
- Prevent looping requests when remote calls return empty
- Include block filter and editor plugin entries in build
- Remove theme styles from the newsletter and template editors, and add the `wp_newsletter_builder_editor_styles` and `wp_newsletter_builder_remove_theme_editor_styles` filters
- Apply the plugin's editor styles and the template's font and colors inside the editor canvas iframe
- Adds a `Null_Provider` email provider that enables all Newsletter Builder functionality except sending email. Editors can build newsletters and export their HTML without connecting an email service provider.
- Adds an Export HTML panel to the newsletter editor to copy the rendered newsletter HTML to the clipboard or download it as an `.html` file.
- Only show published posts in newsletter post blocks, and add the `wp_newsletter_builder_allowed_post_statuses` filter to allow other statuses
- Sanitize template font and color settings, which are output in CSS
- Adds `wp-newsletter-builder/v1/export/{id}` REST endpoint that returns a newsletter's rendered HTML with CSS inlined.
- The suppression group pre-publish check now only applies to providers that use suppression lists.

## 0.8.0 - 2026-05-28

- Adds an email provider for Campaign Monitor integrations which use a single list with segments instead of multiple separate lists.


## 0.7.0 - 2026-04-22

- Adds `wp_newsletter_builder_email_type_additional_fields` filter for adding Fieldmanager fields that can be used to configure email types.
- Removes `Ads` class. See [#345](https://github.com/alleyinteractive/wp-newsletter-builder/issues/345).

## 0.6.1 - 2026-01-26

- Fixed issue where certain exceptions thrown during rendering could result in a blank email being sent to a list.

## 0.6.0 - 2026-01-25

- Add provider class for Beehiiv Send API

## 0.5.0 - 2025-01-13

- Convert to use Alley build system instead of default wp-scripts

## 0.4.0 - 2024-07-03

- Only load Newsletter Builder blocks on Newsletter Builder post types (nb_newsletter and nb_template)

## 0.3.11 - 2024-05-09

- Adds a `NewsletterSpinner` wrapper component for the `<Spinner />` component from `@wordpress/components`
	- [see link to GitHub issue](https://github.com/WordPress/gutenberg/issues/61322)
- Change `nb_newsletter_template` post meta from type `string` to type `number`
- Change SendGrid Provider to send `suppression_group_id` and remove sending `custom_unsubscribe_url`

## 0.3.10 - 2024-05-06

- Removes instances of `@phpstan-ignore-next-line the Fieldmanager doc block is incorrect` which are unnecessary now that WordPress Fieldmanager doc blocks have been updated

## 0.3.9 - 2024-05-06

- Adds `wp_newsletter_builder_allowed_post_types` filter for filtering post types that appear in the post picker

## 0.3.8 - 2024-04-29

- Update dependencies, bump PHP version to 8.1

## 0.3.7 - 2024-04-01

- Adds phpstan package and fixes phpstan issues
- Adds code-quality GitHub workflow

## 0.3.6 - 2024-03-26

- Adds placeholder in the image header block

## 0.3.5 - 2023-11-20

- Update dependencies, minor bugfixes

## 0.3.4 - 2023-11-13

- Allow editing of post block attributes with no block selected. Allow order attribute to be edited.

## 0.3.3 - 2023-11-10

- Add URL override attribute and slotfill to post block

## 0.3.1 - 2023-11-08

- Remove singleton pattern of Email Providers

## 0.3.0 - 2023-11-07

- Set up email provider adapter system

## 0.2.0 - 2023-11-07

- Move templates from static files to using a custom post type

## 0.1.0 - 2023-10-13

- Initial release
