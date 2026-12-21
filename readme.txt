=== do4u.eu ===
Contributors: lwitsolutions
Tags: ai writing, content, seo, woocommerce, alt text
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

do4u.eu tools in wp-admin for posts, pages, media and comments, and with WooCommerce texts for many products at once. Every job is started by you.

== Description ==

do4u.eu connects your site to your do4u.eu account (https://do4u.eu). One plugin, one connection, two kinds of tools:

* **Writing and checking tools** for posts, pages, media, comments and the website. Every tool opens inside wp-admin, already filled in with the right content. You check the form and start the job yourself, because a job uses credits. Results stay suggestions until you take them over.
* **Shop tools** for WooCommerce, if it is active: product descriptions, short descriptions, SEO titles, meta descriptions and image alt texts for many products in one batch, with a free estimate, a review of every field and undo.

The tool forms are part of the do4u.eu service and open in a frame from do4u.eu inside wp-admin; the plugin itself prepares the content, checks every result on your server and saves it.

Your content comes directly from the WordPress database, not through your public website. So the writing tools also work on sites that do4u.eu cannot read from outside: on staging, behind a login or on a server do4u.eu may not call. The few tools that know nothing but an address say so.

Where you find the tools:

* do4u.eu > All tools: the tools with a use in WordPress, and where each one is found. do4u.eu tools without a use in WordPress are not part of the plugin.
* do4u.eu > All tools also writes new texts from your facts: job ad, invitation, company profile, notice, donation appeal and release notes. You can save the result as a new draft.
* do4u.eu > Newsletter: the page opens the newsletter tool right away; choose posts and pages with search and multiple selection and set the main article, and the tool is filled in with their addresses, titles, excerpts and featured images.
* do4u.eu > Shop (with WooCommerce): batches of product texts, SEO texts and alt texts, their review, and the history with undo.
* do4u.eu > Overview and the dashboard box: balance, budget of the site, shortcuts.
* Posts and pages: a sidebar in the block editor and a box in the classic editor with Summarize, Rewrite, Proofread, Translate, SEO title and description, Headlines, FAQ and schema, Social posts, Internal links, Explain terms, Language level, Check accessibility and more (content briefing, inclusive language, outdated content, green claims check, AI transparency check, job ad check; do4u.eu > All tools lists all of them). Unsaved changes are included.
* From a post or page: press release, checklist, questions to the text and contradiction check. A press release can be saved as a new draft; the original stays as it is.
* Post and page lists: the row action and bulk action "Create newsletter" open the newsletter page with the selected posts; the first one is the main article.
* Media library: alt text in the list row, on the edit page and in the media dialog.
* Comments: row actions to check a comment and to get a reply suggestion.
* Tools > Website checks: accessibility, website check, links, structured data and more, for your home page or a page you choose.
* WooCommerce product list: the bulk action "Create texts with do4u.eu" opens the shop tools with the selected products.
* WooCommerce product page: a box that writes the description of this one product, shows suggestions waiting for it and its last changes by do4u.eu.

How results are taken over:

* No job starts and no result is taken over without your click. The writing tools do not publish anything; shop texts you apply appear on a published product right away (see the FAQ).
* Text goes into a field that you then save yourself, or into a new draft. The original post stays as it is. Alt texts, and SEO title and meta description when their fields are not on the screen, are saved directly when you click to take them over.
* Before a field that already has content is replaced, the plugin shows the current value and asks you to confirm.
* With Yoast SEO or Rank Math active, the SEO tool fills their SEO title and meta description: in the editor you save them with the post, otherwise they are saved when you take them over.
* Results count as untrusted. On the server, every takeover checks a nonce and your rights for that item, and cleans the text (sanitize_text_field, wp_kses_post).

The shop tools in detail:

* **Product texts**: description, short description, and on request a new product name and a meta description. do4u.eu receives only the data of the product: name, categories, attributes, weight, dimensions, tags and the existing texts. Numbers in a suggestion that do not appear in this data are marked with a warning.
* **SEO title and meta description**: three variants per product within the usual length limits, using the focus keyword of your SEO plugin if one is set.
* **Image alt texts**: for the main image and, on request, the gallery images of each product, by default only for images without alt text.
* **Texts from the product photo**: for products with little text, do4u.eu looks at the main image and writes description, short description, name and image alt text. do4u.eu is set up to take sizes, materials, certificates and similar facts only from your product data; check every suggestion before you apply it.

How a batch works and where the shop texts go: see the FAQ.

The plugin adds nothing to the public part of your website: no scripts, no styles, no cookies for visitors. The only exception is the optional output of the plugin's own SEO fields on product pages, which is off by default. WooCommerce is not required; without it the shop tools do not appear. They work with the order tables of WooCommerce (HPOS) and the block checkout, which they do not touch.

The interface is in English and can be translated on translate.wordpress.org; the tools inside the iframe follow your WordPress user language in the 26 languages of do4u.eu, otherwise English.

== Installation ==

1. In WordPress, go to Plugins > Add New Plugin, search for do4u.eu, install and activate it.
2. Your do4u.eu account is required; registration is free at https://do4u.eu.
3. In your do4u.eu account, create an API key at https://do4u.eu/api-keys.
4. In WordPress, go to do4u.eu > Settings as an administrator, paste the key and click Connect.

Connecting creates a widget for your site in your do4u.eu account: all tools, session mode, allowed only on the address of your wp-admin, with a budget of 100 credits per day and 1,000 per month that you can change under Settings. wp-admin must run on https, because do4u.eu allows embedding on https addresses only. The shop tools need only the API key, not the widget.

Only administrators can see the settings. Anyone who can edit posts can use the writing tools; the filter do4u_wp_capability changes that. Users with the capability manage_woocommerce (shop managers) can use the shop tools; the filter do4u_shop_capability changes that. Rights for each item are checked in addition.

If you tested an early version of the shop tools as a separate plugin: its tools are now part of this plugin. Deactivate and delete the separate plugin; this plugin takes over its API key and its defaults once.

= How to use =

1. Go to **do4u.eu > Settings**, paste your key into the field **API key** and click **Connect**. The badge next to **Connection** then shows "Connected". Under **Budget of this site** you can change **Credits per day** and **Credits per month** and click **Save budget**.
2. **do4u.eu > Overview** shows your balance and the budget of the site. **do4u.eu > All tools** lists every tool with the place in WordPress where it is found.
3. Edit a post or page. In the block editor open the **do4u.eu** sidebar (in the classic editor: the **do4u.eu** box) and choose a tool, for example Summarize. The tool opens filled with the content of the post. Check the form and start the job; when the result is there, take it over into the field or save it as a new draft.
4. In the media library, use the alt text action of an image; in the comment list, use the row actions to check a comment or get a reply suggestion. **Tools > Website checks (do4u.eu)** checks your home page or a page you choose.
5. With WooCommerce: go to **do4u.eu > Shop**, tab **Create texts**. Choose what to write and select products, click **Get free estimate**, then start the batch on the next page. When it is done, compare every suggestion with the current value and click **Apply ticked suggestions**. The tab **History** lists every change with **Undo**.

== Frequently Asked Questions ==

= How does a shop batch work? =

1. Go to do4u.eu > Shop, or select products in the product list and choose the bulk action "Create texts with do4u.eu".
2. Choose what to write, the fields to fill, tone, length, language (25 languages) and whether the text is for your shop or a marketplace listing. Filter the products by category, status, empty description or search.
3. Get a free estimate. For it, the product data shown on the page goes to do4u.eu; nothing is charged. The page then shows what was sent for each product.
4. Start the batch. The page shows the progress; you can leave it and come back.
5. Compare the current value and the suggestion of every field. Fields with a warning (new numbers, a web or mail address that is not in your data, over the length limit, changed in the shop meanwhile) are not ticked. Apply what you want, field by field, per product or all at once.
6. Every change is kept in the history of the product. Undo shows the values it will restore and asks first, also if the field was changed again since. The history and the suggestions of a batch can be downloaded as CSV files; they are made on your server from the data stored in WordPress.

Batches are shared by all shop managers of the site; the list of batches can show only your own.

= Where do the shop texts go? =

* Description, short description and name through the WooCommerce product object, like a normal save.
* SEO title and meta description into Yoast SEO, Rank Math, SEOPress or The SEO Framework if one of them is active. Otherwise into the plugin's own fields of the product, which the plugin can use for the document title and the meta description tag of product pages (off by default).
* Alt texts into the alt text of the image in the media library.

= What does a job cost? =

Every job you start uses credits from your do4u.eu account, at the prices shown on https://do4u.eu/en/pricing. The form shows an estimate. Opening and filling in a tool is free. If do4u.eu cannot complete a job, it costs nothing. The budget of the site limits what all users of the site can use together in the writing tools; alt text jobs and shop batches are the exception, see "What are the limits?".

= What does a shop batch cost? =

Batches use credits of your do4u.eu account at the same prices. The estimate is free. When the batch starts, do4u.eu reserves the estimate and charges what the results really use. Entries that fail or are cancelled before they run cost nothing.

= How many products can one batch hold? =

As many as your do4u.eu package allows per batch (Free: 20). Set "Entries per batch" under do4u.eu > Shop > Settings to the same number. For a large catalogue, create one batch per page of the product choice.

= How long does a batch take? =

Usually minutes. do4u.eu runs batches with lower priority than single jobs, so at busy times it can take longer. You can close the page; the batch keeps running and its suggestions wait for you.

= Do the product texts go live immediately? =

No. Nothing changes in your shop before you apply a suggestion. Applied texts are saved like an edit in the product screen; a published product shows them right away, so check them first. Every change can be undone under do4u.eu > Shop > History; the box on the product page links there.

= Why did alt texts or texts from the photo fail in a batch? =

do4u.eu loads each image of a batch from its public address. Images on a local, private or password-protected site cannot be read; those entries cost nothing.

= Which tools need a public address? =

Tools that know nothing but an address, because do4u.eu has to read the page itself: website check, broken link check, image check, social card check, hreflang check, duplicate content check, llms.txt generator, find baked-in image text and alt text checker. Pages behind a login, a password or in a private network cannot be read this way. The plugin marks these tools. All other writing tools get your content from WordPress. In the shop tools, the images of a batch need a public address.

= Why are newsletters only made from published posts? =

A newsletter needs links that work for your readers. Drafts and password-protected posts are left out, and the page says so. Each article goes along with its title, excerpt and featured image, so do4u.eu can write about it even if it cannot read the page itself. The image appears in the mail if its address is public and uses https.

= My site uses a Content Security Policy. =

Allow https://do4u.eu in frame-src for wp-admin. The widget loader comes with the plugin, so script-src needs no change.

= Does it work with SEO plugins? =

The SEO tool of the editor fills SEO title and meta description of Yoast SEO and Rank Math. The shop tools write SEO title and meta description of products into Yoast SEO, Rank Math, SEOPress or The SEO Framework, and use their focus keyword.

= Which product types do the shop tools handle? =

Simple, variable, grouped and external products. Variations are not changed; their parent product is.

= In which languages are product texts written? =

Product texts, SEO texts and texts from photos in 25 languages: English, German, Polish, French, Spanish, Italian, Dutch, Czech, Slovak, Ukrainian, Bulgarian, Danish, Greek, Estonian, Finnish, Irish, Croatian, Hungarian, Lithuanian, Latvian, Maltese, Portuguese, Romanian, Slovenian and Swedish. Alt texts in a batch are written in English, German or Polish.

= What are the limits? =

* Writing tools need JavaScript. The product box works in the classic product editor only.
* Tools that get your content from WordPress see what is stored there, not the theme, shortcodes or dynamic blocks. Shortcodes are removed, not run, and the_content is not applied, because that would run the code of other plugins.
* Alt text jobs in the media library run on your server, not in the iframe, because the form there cannot be given a file. They use the API key directly, so the budget of the site does not limit them. Images must be JPEG, PNG, WebP or GIF of at most 5 MB, stored on this server; a smaller size of the image is sent if the original is too large. The dialog checks this before you start.
* Shop batches use the API key directly too, so the budget of the site does not limit them; the estimate shows the price before you start.
* A newsletter takes up to 8 articles.
* Rewrite, Proofread and Language level work on plain text: their results have no headings or links. Translate keeps the HTML.
* An HTML result can contain links. The plugin removes scripts, unsafe addresses and links that were neither in your text nor point to your own site (the link text stays); images from other sites are replaced by their alt text. Check every draft before you publish it. Shop results do not take over HTML from do4u.eu: the plugin builds paragraphs and lists itself; a web or mail address in a result stays plain text and is marked.
* Changing the budget replaces the widget, because do4u.eu cannot edit one. Tools that are open must be opened again.
* If the address of your site changes, the do4u.eu pages show a notice with "Connect again": the browser would otherwise refuse the writing tools.
* Shop tools: variations get no texts of their own, the parent product does; category descriptions are not written; images must be reachable from the internet; WooCommerce 9.0 or newer.
* Developers: the filter do4u_wp_capability sets the capability for the writing tools (default edit_posts), do4u_wp_post_types the post types that get the editor tools, do4u_shop_capability the capability for the shop tools (default manage_woocommerce), and do4u_shop_product_text changes the product facts that a shop batch sends to do4u.eu. With WP-CLI, `wp do4u batches` lists the stored batches of the shop tools (local data only).

== Screenshots ==

1. All tools, with the place where each one is found in WordPress.
2. Shop: choose what to write and the products, with the state of their texts.
3. Shop: free estimate, with everything that will be sent.
4. Shop: review of every field, current value and suggestion, with warnings and word changes.
5. Shop: history with undo and CSV download.
6. Product page: the do4u.eu box with suggestions waiting and the last changes.
7. Settings: one connection for all tools.

== External services ==

This plugin uses the do4u.eu service (https://do4u.eu), operated by LW IT Solutions Company Lukas Wójcik, Łódź, Poland. Data is processed as described in the do4u.eu privacy policy (linked below).

do4u.eu terms of service: https://do4u.eu/en/legal/terms · privacy policy: https://do4u.eu/en/legal/privacy · data processing agreement: https://do4u.eu/en/legal/dpa · legal notice: https://do4u.eu/en/legal/imprint · trust center: https://do4u.eu/en/trust · prices: https://do4u.eu/en/pricing

The plugin reads your content from the WordPress database. It sends no requests to your own website, neither itself nor through do4u.eu, except that the tools listed above as needing a public address are given the address you see in their form, that a newsletter is given the addresses of the chosen posts and of their featured images (do4u.eu may load these public pages and images, and an image may appear in the mail), and that do4u.eu loads the images of a shop batch from their public addresses.

From your WordPress server to https://do4u.eu/api/v1/, always with your API key in the Authorization header and the plugin's own user agent, which does not contain the address of your site (alt text jobs also send an Idempotency-Key header, a hash that lets do4u.eu recognise a repeated click):

* When an administrator connects, changes the budget, or clicks "Connect again" after the address of the site changed: GET /balance and GET /widgets to check the account; POST /widgets with a name that contains the host name of your site, its address (origin), the budget, the setting that all tools are allowed, session mode, the confirmation that the widget is used behind a login, and the setting "do not store"; DELETE /widgets/{id} for a replaced widget.
* When anyone opens a tool, and again when an open tool renews its session after 60 minutes: POST /widgets/session with the widget id, the name of the tool, the session length of 60 minutes and, as "subject", a pseudonym derived from your WordPress user id with the salts of your site (not the id itself), so that one user cannot see the results of another.
* When you click start in the alt text dialog: POST /jobs with the image file from your media library, its file name and title, and your language; then GET /jobs/{id} until the result is there. This job is set to "do not store".
* On the overview page: GET /balance and GET /widgets/{id}, at most every five minutes, or when you click "Refresh". In the dashboard box (only shown while the site is connected): GET /balance, at most every five minutes. On the tools page: GET /tools and GET /widgets, cached for six hours; the alt text dialog and the tool dialogs show a price only from that cache, and a budget warning only from values stored in WordPress; the Site Health test of the plugin uses only values stored in WordPress. On the pages of the shop tools: GET /balance, at most every five minutes.
* Shop tools, when you ask for an estimate: POST /batches with "estimate_only": true. When you start a batch: the same request with "estimate_only": false. Both contain the chosen tool, the options (tone, length, channel, language, whether a meta description is wanted, how categories are listed) and one row per product or image:
  * for product texts and SEO texts: the product name, categories, attributes, weight, dimensions, tags, the current short description and description as plain text, and for SEO texts the focus keyword of your SEO plugin;
  * for alt texts: the public address of the image, its file name, the product name and the image title;
  * for texts from the photo: the public address of the main image and the product name, categories, attributes, weight, dimensions, tags and short description.
* Shop tools, while a batch runs (first after 5 seconds, then every 15 seconds while its page is open and shown in the browser; after an error after 30 seconds, at most five times in a row; or when you click "Check now" or "Try again"): GET /batches/{id}. When it is done: GET /batches/{id}/result.csv. "Cancel" first asks for the state of the batch: a batch that is already done is imported, not cancelled. When a running batch is cancelled, when a batch is deleted, after the import if "Delete a batch at do4u.eu as soon as its results are imported here" is on (default), and when an older finished batch drops out of the list of the newest 50: DELETE /batches/{id}. do4u.eu keeps the results of a batch until they are deleted this way, at the latest at the date that do4u.eu reports for the batch, which its page shows.
* When an administrator disconnects, or when the plugin is deleted: DELETE /widgets/{id}.

From your browser to https://do4u.eu, only after you open a writing tool or the Newsletter page, not when you merely view a list or an editor:

* An iframe with the do4u.eu form and its files (the small loader that creates it comes with the plugin), with your IP address, browser data, the origin of wp-admin and your language. No do4u.eu cookie is used. The session token travels in the address fragment and is valid for 60 minutes, for this tool and this user.
* The plugin hands the content that fills the form to the do4u.eu form in your browser; the form sends it to do4u.eu when you start the job. Depending on the place these are: the current text or HTML of the post (block comments and shortcodes removed, shortcodes not executed), its title, its address and the addresses and titles of up to 200 public posts and pages for internal links; for a press release also the name of your site; addresses, titles, excerpts (or, without an excerpt, the first 600 characters of the text) and featured image addresses of the selected posts for a newsletter; the text of a comment, without the name of its author; title, descriptions and categories of a product; the saved content of the checked page as a small HTML document with its title (or the name of your site) and its language (for a home page that lists your latest posts: title, address and content of the 10 newest posts), or for address tools its address.
* When you start a job, what is in the form at that moment goes to do4u.eu, together with the session token. The site widget is set to "do not store": do4u.eu deletes the submitted content when the job is done and the result after it has been fetched, at the latest after one hour. Your do4u.eu account keeps the job itself (tool, time, credits) without its content.

The shop tools run between your server and do4u.eu only; your browser does not contact do4u.eu for them. The plugin sends no data about visitors, customers or orders of your website. It sends comment text only if you open a comment tool and start the job.

== Privacy ==

In WordPress, the plugin stores:

* the API key, encrypted with the WordPress salts (changing the salts requires saving the key again);
* the id, address and budget of the site widget;
* the list of tools for six hours, the balance and the budget use of the site for up to one hour (asked again after five minutes), a notice for one minute, and for two hours which user started an alt text job;
* for drafts it created, a reference to the original post in the custom field _do4u_wp_source;
* for the shop tools: their settings; the newest 50 batches (batches that are still running are kept beyond that) with the data sent, the suggestions, what was applied and the WordPress users who estimated and started them; for every product it changed a history of the last 20 changes with the old and new values and the user who applied them; a list of the last 200 changes of the site (time, user, product, fields); the plugin's own SEO title and meta description fields if no SEO plugin is active, the balance for five minutes, a notice for the next page view, and for each user who hides the WooCommerce notice of the plugin that choice.

Deleting the plugin revokes the widget at do4u.eu as far as it can be reached and removes all of this, on every site of a network. Drafts, product texts, names and alt texts you took over remain, as do values written into an SEO plugin.

== Changelog ==

= 1.5.0 =
* Tool dialogs ask before closing when a result has not been taken over yet, a tool page asks before it is left, and several dialogs no longer share element ids.
* An expired security token of the page is reported as such ("Reload the page"), not as a network error; the same in the progress of a shop batch.
* When an open tool cannot renew its session, the dialog says so instead of staying silent.
* Newsletter: articles can be moved up and down, the focus stays in the list after "Remove", an older search answer can no longer replace a newer one, and a failed search says so.
* Editor: a filter field for the tool list in the sidebar and in the classic box; without https the editor, the product box and the list actions say that the tools are blocked instead of offering them.
* Editor on WordPress 6.4: taking over an excerpt no longer stops at a missing editor function.
* Shop: choosing a tool with the arrow keys no longer reloads the page at every step; "Show products" loads the choice.
* Shop: the filter for empty descriptions also finds texts with only spaces or empty paragraphs, like the text overview; word counts are right for accented letters; the product search has a visible label.
* Settings: wider budget fields, a note when the budget per day is higher than per month, and dismissible notices; errors are announced at once.
* Links that open do4u.eu in a new tab say so to screen readers; focus and states in Windows high contrast mode.
* Each Ajax handler checks its nonce itself.

= 1.4.0 =
* The service address is fixed to https://do4u.eu; a constant in wp-config.php can no longer change it. The tool frame loads only from https://do4u.eu.
* HTML results: links and images are checked with the HTML API of WordPress. Links that were neither in your text nor point to your site lose their address and keep their text; images from other sites are replaced by their alt text.
* Shop: "Cancel" first asks for the state of the batch; a batch that is already done is imported, not cancelled, so no result is lost. A batch that do4u.eu no longer has shows a clear message.
* Shop: the list of the newest 50 batches never drops a running batch, and an older finished batch is also removed at do4u.eu.
* Shop: "Discard" checks the right to edit the product; the list of batches shows that batches are shared and can show only your own.
* Shop: undo in the plugin's own dialog with the values it restores, history and suggestions as CSV files, word changes in the review, checks before "Get free estimate", progress for screen readers, "Try again" after an error, no checking while the tab is in the background.
* Shop: the WooCommerce notice can be hidden for good per user; WP-CLI command `wp do4u batches`.
* Overview: balance and budget are asked at most every five minutes, with a "Refresh" button.
* Tool dialogs show the price and a budget warning from stored values; the alt text dialog checks the image before you start.
* A notice with "Connect again" when the address of the site changed, and a Site Health test that uses only stored values.
* Clearer messages when a job could not be completed, "Try again" after network errors, focus rings and status texts that do not rely on colour alone.
* Readme: complete lists of what is sent and stored, Tested up to 7.2.

= 1.3.3 =
* Readme: a "How to use" section, a note on how the tool forms open, neutral wording and Tested up to 7.1.
* Widget loader: the message listener of a closed or replaced tool frame is removed.
* Author is now LW IT Solutions.

= 1.3.2 =
* Confirmation dialogs fit narrow screens (box-sizing), instead of being cut off at the right edge.
* Without https the note that the tools cannot open is shown on every do4u.eu page, the status says "Connected, tools blocked", and the newsletter page no longer shows an empty frame.
* Website checks show a lock and the reason for checks that are not in the plan or only work at do4u.eu (from the cached tool list).
* All tools: on narrow screens the current category chip is scrolled into view and a fade shows that the chip row scrolls.
* Newsletter: labels stay next to their fields, and the list of posts shows that it scrolls.
* Shop: Batches and History become cards on narrow screens, the coverage bars have the same length, select arrows have room, checkbox labels wrap with a hanging indent, and the connection uses the same status pill as the other pages.
* Shop: the estimate note no longer points to a section of the next page as if it were here; a batch that no longer exists links back to the list.
* Smaller: "Buy credits" underlines only the words, "Summarize" is spelled one way.
* Shop: a cancelled confirmation dialog returns the focus to the button that opened it.

= 1.3.1 =
* Shop > Create texts: the note next to "Get free estimate" has some space to the button and wraps below it on small screens.

= 1.3.0 =
* Overview: the budget bars show a marker for an even pace up to now and a forecast for the end of the month, with the date when the budget would be reached.
* Overview: the parts of the balance ring show their credits and share on hover and keyboard focus, and a small time line shows until when free and paid credits are valid.
* All tools: matches are highlighted while typing, quick filters "In my plan" and "Free", and the "/" key jumps to the search field.
* Shop, Create texts: an overview of empty descriptions, short descriptions and alt texts of the products shown, with buttons that select exactly those products.
* Shop, review: chips for every entry show its state and jump to it, the toolbar counts the ticked fields, and every suggestion shows its number of words against the current text.
* Fixes: option fields keep their label in the same line, select fields have room for the arrow, and the History text no longer touches the tabs.
* No change to what is sent to do4u.eu or stored; animations are skipped with reduced motion.

= 1.2.0 =
* Overview: connection status, balance as a ring of free and paid credits, budget of the site as bars for today and this month, and the places of the tools as cards with icons.
* Sites that are not connected see three first steps and one button instead of a bare notice.
* All tools: categories as buttons with counts, an icon and colour per category, price and "needs a public address" as badges, locked look for tools outside the plan, and an empty state with a way back.
* Website checks: both groups as cards that say where the content comes from; the newsletter picker shows how many of its places are used and marks the main article.
* Settings: status badge of the connection, units next to the budget fields, and "Disconnect" asks in the plugin's own dialog first.
* Shop: state badges and progress bars in the list of batches, changed fields as chips in the history, empty states with a next step.

= 1.1.0 =
* New: shop tools for WooCommerce under do4u.eu > Shop: batches of product texts, SEO title and meta description, image alt texts and texts from the product photo; free estimate; review with warnings and per-field selection; history with undo; bulk action in the product list; suggestions and history in the product box; support for Yoast SEO, Rank Math, SEOPress and The SEO Framework. They replace an early separate test version of the shop tools and use the same connection.
* New: link to the settings in the plugin list.
* The widget loader comes with the plugin; do4u.eu is only contacted for an opened tool. The dashboard box appears only while the site is connected and asks for the balance at most every five minutes.
* Without https, connecting keeps a valid API key for the shop tools and says that the writing tools need https.

= 1.0.0 =
* The SEO tool fills SEO title and meta description of Yoast SEO and Rank Math, if active.
* New: do4u.eu tools inside wp-admin through the do4u.eu widgets, at the place where each one is useful.
* New: newsletter page with a selection of posts and pages.
* New: tools at the right places: editor sidebar and box, post and page lists, media library and media dialog, comments, website checks, WooCommerce product, dashboard.
* New: content comes from the WordPress database, so the tools work on protected and staging sites.
* New: session mode: the API key stays on the server, the browser only gets short-lived tokens.
* Renamed to do4u.eu.
* Removed: the old workbench with five tools and its stored previews. The API key is kept.

= 0.2.0 =
* First public version. API address https://do4u.eu/api/v1/, the plugin's own user agent, readme.txt, uninstall also removes locks and notices.

= 0.1.0 =
* Private preview for testing.

== Upgrade Notice ==

= 1.5.0 =
Safer closing of tool dialogs, clearer messages when a page has expired, keyboard fixes in the shop tools and a filter for the editor tools. No change to what is sent.

= 1.4.0 =
Fixed service address, safer handling of links and images in HTML results, and a cancelled shop batch no longer loses results that were already done.

= 1.3.3 =
Readme with a "How to use" section and a small fix in the widget loader. No change to what is sent.

= 1.1.0 =
Adds the shop tools for WooCommerce.
