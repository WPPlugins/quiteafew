=== Quite a Few Analytics ===
Contributors: editid
Tags: analytics, privacy, statistics, ai crawlers, cookie-free
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie-free analytics from Quite a Few, plus reports of the AI crawlers (GPTBot, ClaudeBot, PerplexityBot…) that read your site.

== Description ==

This plugin connects your WordPress site to [Quite a Few](https://quiteafew.com/), a cookie-free web analytics service. It needs a Quite a Few account: the analytics, the dashboard and the data are on quiteafew.com, not in WordPress.

**Analytics.** The plugin adds Quite a Few's tracking script to every page of your site, exactly as the Installation page on quiteafew.com gives it. The script sets no cookies and stores nothing on the visitor's device.

**AI crawlers.** Crawlers such as GPTBot, ClaudeBot, PerplexityBot and Googlebot don't run JavaScript, so no analytics script ever sees them; only your server does. With a server token, the plugin tells Quite a Few about requests from known crawlers and AI agents, and requests for llms.txt or Markdown files, after the page has been sent. Your dashboard's AI page then shows which AI companies read your site, how often, and which pages.

Features:

* Settings › Quite a Few: paste the Site ID and Script URL from your website's Installation page.
* Logged-in administrators aren't counted (you can turn this off).
* Optional crawler reporting with a server token from your website's AI page, sent after the response so it never slows a page down. Ordinary visitors' page views are never reported; only crawlers, AI agents and requests for llms.txt or Markdown files are.
* Works with a tracking subdomain (stats.example.com) or a hosted address (example-k3x9q2.qaf.systems).

== External services ==

This plugin relies on Quite a Few (https://quiteafew.com/), a third-party web analytics service, to count visits and crawler requests. Nothing is sent until you enter your Site ID and Script URL in Settings › Quite a Few.

**The tracking script.** Once the Site ID and Script URL are set, every front-end page includes a script tag that makes your visitors' browsers load the script from the Script URL you entered (your tracking subdomain or your hosted address, both run by Quite a Few). The script sends Quite a Few page views and any custom events you add: the page address (with its query string removed, except campaign tags such as utm_source), the referring page, the screen width, display preferences (such as dark mode or reduced motion), scroll depth, time on page and page-speed measurements. The browser's IP address and user agent reach Quite a Few with each request: the IP address is used to look up the country and region and to compute a daily visitor ID, then discarded; the user agent is reduced to the browser, operating system and device type. No cookies are set.

**Crawler reporting (optional).** Only if you enter a server token, your server sends a request to https://collect.quiteafew.com/api/crawl after it answers a request from a known crawler or AI agent (by user agent, or a Web Bot Auth Signature-Agent header) or a request for llms.txt, llms-full.txt or a .md/.mdx file. It sends: your Site ID, the requested URL, the requester's user agent and IP address, the request method, the response's status code and, when present, the Web Bot Auth headers (Signature, Signature-Input, Signature-Agent). The IP address is only used to check the crawler against its operator's published IP ranges and is not stored. Other requests from ordinary visitors are not sent.

Quite a Few's terms of service: https://quiteafew.com/terms
Quite a Few's privacy policy: https://quiteafew.com/privacy

== Installation ==

1. Install and activate the plugin.
2. On quiteafew.com, add your website and open its Installation page. The tracking snippet there looks like `<script defer src="https://stats.example.com/script.js" data-site="…"></script>`.
3. In WordPress, go to Settings › Quite a Few. Paste the `data-site` value as the Site ID and the `src` value as the Script URL, then save.
4. Optional, for AI crawlers: on your website's AI page on quiteafew.com, set up crawler tracking, copy the server token (it starts with `qafs_`) into the Server token field and save. If your site is behind Cloudflare or another proxy or CDN, also tick "My site is behind a proxy or CDN".

To check it works, open your site in a private window and look for the visit in your dashboard's Realtime view. For crawlers, use "Check my site" in the crawler setup on the AI page.

== Frequently Asked Questions ==

= Do I need a Quite a Few account? =

Yes. The plugin connects WordPress to Quite a Few; your statistics are on quiteafew.com.

= Does it set cookies? Do I need a cookie banner? =

The script sets no cookies and stores nothing on the visitor's device. Whether you need consent depends on where you and your visitors are; Settings › Compliance on quiteafew.com checks your setup.

= Why don't I see my own visits? =

Logged-in administrators aren't counted by default. Untick "Don't count logged-in administrators" in Settings › Quite a Few, or check from a private window.

= Crawler reports don't arrive. =

Crawler reporting runs in WordPress, after each response. If a page cache or CDN answers a request without running WordPress, that request isn't reported. Check that the server token is saved (the settings page shows its last four characters) and use "Check my site" on the AI page.

= Does crawler reporting slow my site down? =

No. Ordinary visitors are only checked against a list of crawler names. For crawler requests, the report is sent after the response has been finished, without waiting for an answer.

== Changelog ==

= 1.0.0 =
* First release: tracking script, administrator exclusion, AI crawler reporting.

== Upgrade Notice ==

= 1.0.0 =
First release.
