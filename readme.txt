=== LLM Markdown Output ===
Contributors: renekirk
Tags: markdown, llm, ai, content, agents
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Expose clean Markdown versions of public posts, pages, and custom post types for LLMs and agents.

== Description ==

When someone (or something) visits a public singular URL on your site, they normally get the full HTML page — header, menus, sidebars, cookie banners, the lot. That is a pain for LLMs and other tools that only need the actual content.

LLM Markdown Output adds an alternate Markdown representation of the same page. Same post, same URL, less noise.

**Request Markdown with a query argument:**

`https://example.com/my-post/?output_format=md`

`?format=md` works too. If you enable it in settings, clients can also send `Accept: text/markdown` and get Markdown back without changing the URL.

Normal visitors see nothing different. HTML pages stay HTML.

= Features =

* Markdown via `?output_format=md` or `?format=md`
* Optional `Accept: text/markdown` content negotiation
* Alternate `<link rel="alternate" type="text/markdown">` discovery tag in `<head>`
* Optional `data-llm-hint` attribute with a customisable message for agents
* Per-post-type controls for public content types
* Configurable excerpt, metadata, author, and taxonomy sections
* Built-in HTML-to-Markdown converter (no Composer dependencies)
* Developer filters and actions for customisation

= Security =

Markdown is only served when all of the following are true:

* The request is for a singular public view
* The post is published and publicly viewable
* The post type is public and enabled in settings
* The post is not password-protected

Drafts, private posts, and disabled post types are not exposed. If someone explicitly asks for Markdown for unavailable content, they receive a 404.

= Privacy =

This plugin does not collect, store, or transmit visitor data. Settings are saved in your WordPress database. Markdown is generated on demand from your existing content.

== Installation ==

1. Upload the `llm-markdown-output` folder to `/wp-content/plugins/`, or install the plugin through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Configure options under **Settings → LLM Markdown Output**.

== Frequently Asked Questions ==

= How is this different from the "LLM Markdown" plugin on WordPress.org? =

This plugin uses the slug `llm-markdown-output` and serves Markdown via query arguments (`?output_format=md`) and optional `Accept: text/markdown` negotiation. The similarly named plugin on WordPress.org uses `.md` URL suffixes and YAML front matter. They are separate plugins by different authors.

= Does this plugin phone home or use external services? =

No. All processing happens on your server.

= Can I disable Markdown output without deactivating the plugin? =

Yes. Use the **Enable Markdown output** checkbox on the settings page.

= Does Markdown output affect normal HTML visitors? =

No. HTML is served unless a client explicitly requests Markdown.

= Can I customise the Markdown document? =

Yes. Use the `llm_markdown_output_markdown`, `llm_markdown_output_content_html`, `llm_markdown_output_metadata`, and related filters documented in the plugin source.

== Screenshots ==

1. Settings page with general and content options.

== Changelog ==

= 1.0.0 =
* Initial release.
* Markdown via query string and `Accept` header.
* Settings page, HTML-to-Markdown conversion, and alternate link discovery with optional `data-llm-hint`.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
