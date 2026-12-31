=== AmphiBee MCP Connector ===
Contributors: ogorzalka
Tags: mcp, model-context-protocol, ai, oauth, abilities-api
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 3.3.0
License: MIT
License URI: https://opensource.org/license/mit

Exposes WordPress content management as Model Context Protocol tools, with a built-in OAuth 2.1 provider so a remote AI client can connect by URL.

== Description ==

An AI client that can read and write your site has to be able to reach it, prove
who it is, and be told what it may touch. This plugin does all three: it
publishes WordPress content management as [Model Context Protocol](https://modelcontextprotocol.io)
tools, and it ships the OAuth 2.1 provider those clients expect, so connecting
one is a matter of handing over a URL.

Nothing in it is specific to one site. What it publishes is configurable, what
it refuses is enforced in three independent layers, and the tool set is
extensible through a filter.

= What a client gets =

29 first-class tools, each with its own input schema and behaviour annotations,
in six sets that switch on and off independently:

* **Posts and pages** — `get-posts`, `get-post`, `get-pages`, `create-post`, `update-post`, `delete-post`, `set-post-terms`
* **Taxonomies and terms** — `get-taxonomies`, `get-terms`, `create-term`, `delete-term`
* **Media library** — `get-media`, `upload-media-from-url`, `update-media`, `set-featured-image`, `delete-media`
* **Navigation menus** — `get-menus`, `get-menu-items`, `get-menu-locations`, `create-menu`, `add-menu-item`, `update-menu-item`, `delete-menu-item`, `assign-menu-location`
* **Users** *(off by default)* — `get-users`, `get-user`
* **Site information** — `get-site-info`, `get-post-types`, `update-option`

Tools are published individually rather than behind a generic
"discover then execute" pair, so a client sees every tool and its schema in its
first `tools/list` and can call one directly.

Abilities registered by *other* plugins can be republished through the same
connector, chosen one by one. Anything a provider explicitly annotates as
read-only is offered by default; anything else, including abilities that
annotate nothing, is not — an unstated annotation is not an implicit "harmless".

= It does not phone home =

The plugin has no licence server, no analytics endpoint, no update channel of
its own, and the settings screen loads no web font and no remote icon.

It makes exactly two kinds of outbound HTTP request, and **both are loopback
requests to your own site**: a five-minute-cached probe that fetches your own
two OAuth discovery documents to check your web server does not block them, and
the end-to-end connection test described below, which you start by pressing a
button. Neither one leaves your server. Nothing about your content is sent
anywhere.

= Security model =

Three layers, each assuming the others may be wrong.

**Capabilities.** Every tool checks the capability for the specific object it
touches — `edit_post` on the post being edited, not a blanket `edit_posts`. A
connected client can never exceed the WordPress permissions of the user who
authorised it. The endpoint is gated on a configurable capability, re-checked on
every token refresh, so demoting or deleting a user disconnects them instead of
leaving a valid token behind.

**Scopes.** A grant carries `read` or `read write`. A read-only grant is refused
any tool annotated as changing the site, whatever the user behind it could
otherwise do.

**Read-only mode.** A site-wide switch that stops write tools being registered
at all. This is the setting to use when bringing a connector up on a live site:
prove the transport and the authentication work, then grant writing.

The OAuth provider uses the authorization code flow with **mandatory PKCE S256**
(`plain` is neither advertised nor accepted), a real consent screen rather than
silent approval, exact redirect URI matching, single-use codes deleted before
validation, and rotating refresh tokens. Client secrets are stored as password
hashes; tokens and codes as SHA-256 digests. A database dump does not confer the
ability to act as any connected client.

= What it deliberately does not do =

No user creation, role change or password reset. Those are
privilege-escalation primitives, and handing them to a client a prompt can steer
is a poor trade for the convenience. Option writing is restricted to an
allow-list (`blogname`, `blogdescription`) rather than to `manage_options`,
which would otherwise cover `siteurl`, `home` and `default_role`.

= For developers =

Publish your own tools by implementing `AbilityGroup` and appending it to
`mcp_connector_ability_groups`. Eleven filters in all cover the settings, the
group list, the published tool list, the server instructions, prompts and
resources, the option allow-list, the third-party ability selection and its
provider profiles, the addressable post type set, and the custom field readers.

Source, issues, and the full hook reference with examples:
[github.com/Pollora/McpConnector](https://github.com/Pollora/McpConnector).

= Translations =

Six languages ship complete: German, Spanish, French, Italian, Dutch and
Brazilian Portuguese. WordPress picks one from the site's own language setting;
there is nothing to configure.

Developed and maintained by [AmphiBee](https://amphibee.fr).

== Installation ==

This plugin needs the [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/)
for the MCP transport itself. Install it from **Plugins → Add New**, or with
`wp plugin install mcp-adapter --activate`.

A site managed with Composer can instead run `composer require
wordpress/mcp-adapter`, and must then define `WP_MCP_AUTOLOAD` to `false`
before WordPress loads its plugins: installed that way the adapter has no
`vendor/` of its own to find, and the constant tells it its classes are already
autoloaded by the project.

There is no `Requires Plugins: mcp-adapter` header yet: the adapter was not on
wordpress.org when it was left out. Nothing fatals without the adapter, and the
plugin's dashboard states what is missing and how to install it.

1. Install and activate this plugin.
2. Install the MCP Adapter by hand, as above.
3. Visit `Settings → MCP Connector`. Until a client holds a live token, that
   address opens a four-step setup assistant.

The assistant checks every environmental requirement first, and each failure
states the literal change that fixes it. Pretty permalinks are required, and so
is HTTPS for any remote client.

= Your web server must not block /.well-known/ =

This is the single most common reason a connection fails, and it fails
invisibly: the client reports an unreachable server, and nothing appears in any
WordPress log, because the request never reaches PHP.

RFC 8414 and RFC 9728 pin the two OAuth discovery documents to the site root,
and the usual "deny all hidden files" nginx rule blocks them:

`location ~ /\. { deny all; }` is wrong — use `location ~* /\.(?!well-known\/) { deny all; }`

The setup assistant probes both documents and prints the line to change when
they do not answer.

= Behind a CDN =

`/oauth/authorize` is a dotless GET path, which is exactly what a "cache HTML
pages" edge rule matches. It is only ever served to signed-in users, so a rule
that excludes session cookies already skips it, and the responses carry
`no-store`. But a cache rule with an explicit edge TTL overrides origin headers,
and a *response header* rule usually has no cookie condition at all. On such a
setup, exclude this path from both. A cached authorization redirect carries
somebody else's one-time code.

== Frequently Asked Questions ==

= Which clients does it work with? =

Any client that speaks the Model Context Protocol over HTTP with OAuth 2.1 —
Claude, ChatGPT and Cursor among them. The setup assistant includes a
walkthrough per client, because they differ in one respect: some register
themselves and need nothing pasted back, and some want an identifier and secret
created here first.

= Does it send my content to an AI provider? =

No. The plugin has no AI provider, no API key and no credit. It is the thing
being read: a client you connect and control does the reading, over a connection
you authorised and can revoke from the settings screen.

= What does the connection test actually do? =

It runs the whole chain for real, over loopback HTTP: it registers a throwaway
application, authorises it, redeems the code, calls `initialize` and
`tools/list` with the resulting token, and reports which of the seven steps
stopped. Then it deletes the client and the token it created — and the cleanup
is a reported step, not a silent one, on the failure path as well as the success
path.

Two things are worth knowing before pressing the button. The requests are real
HTTP rather than direct calls into the plugin's own controllers, deliberately: a
direct call would prove the PHP works while saying nothing about the web server
in front of it, which is where the failure usually is. And the authorisation
step **replays your own session cookies** to that loopback request, because the
consent screen is a page a signed-in user approves. Forging a session instead
would work too and would leave a session token behind; reusing the request's own
does not.

= Why does a connected client's content keep my Gutenberg block markup? =

Because the plugin does not sanitise post content before handing it to
`wp_insert_post()`, and that is deliberate. WordPress already runs
`content_save_pre`, which applies KSES for any user without `unfiltered_html`.
Adding a `wp_kses_post()` pass on top would strip block delimiters
(`<!-- wp:paragraph -->`) and would do it even for an administrator. The
capability system is the right place for that decision, and it is already making
it.

= Can a client reach post types I use for storage rather than content? =

Not unless you say so. A site accumulates post types that are storage —
telemetry, form definitions, a search corpus — and treating `post_type` as a free
string would make all of them reachable by a client that guesses the slug. The
addressable set is explicit, defaulting to types that are both public *and*
declared to the REST API. Everything else is refused whatever slug is asked for.

= A client was connected and now it is not. What changed? =

Most often the MCP Adapter was deactivated. Without the `Requires Plugins`
header WordPress no longer refuses to deactivate it while this plugin runs, and
deactivating it removes the MCP endpoint — nothing fatals, the OAuth provider
and the abilities keep working, but every connected client drops. The dashboard
check named "MCP Adapter" is where that becomes visible.

= What happens to my data if I delete the plugin? =

Deleting removes the settings, the registered clients, and every access and
refresh token. Deactivating does not: deactivating is routinely how an
administrator tests something, and it should not disconnect every client that
would otherwise still work on reactivation.

= Why does it require WordPress 6.9? =

The Abilities API, which the tools are registered through, arrived in core in
6.9. Before that there is nothing to register them with.

== Screenshots ==

1. Step one of the setup assistant: every environmental requirement checked before you are handed a URL, including the two that otherwise fail invisibly — a web server blocking /.well-known/, and a missing MCP Adapter.
2. The dashboard: whether a client can connect right now, and if not, which link of the chain is broken.
3. Tools: the six built-in ability groups, each switched on or off independently. Everything not published here is refused, whatever a client asks for.
4. Security: the required capability, read-only mode, and the two OAuth switches.
5. The end-to-end connection test, having run: seven steps over real loopback HTTP, from the discovery documents to a tool list fetched with a token it obtained itself.

== Changelog ==

= 3.3.0 =

* Security: stricter redirect URIs and client names, a warning on the consent screen for self-registered clients, a code presented twice revokes its tokens, repeated wrong secrets are answered 429, and one address keeps at most ten registrations that never connected.
* Security: abilities returning text written by others declare themselves untrusted, which pollora/adi uses to ask a person before the writes that follow.
* Added: writing abilities can tell what they would change and put it back, for PHP code such as pollora/adi. No new tool.
* Fixed: backslashes are kept on write, block JSON included; a page template the theme lacks is refused; an undated draft has an empty date.

= 3.2.0 =

* Added: an ability may name an OAuth scope of its own, which the consent screen offers and a token then needs to call it.

= 3.1.1 =

* Security: an access token is now honoured by REST requests only, and the consent screen no longer redirects before sign-in. Update as soon as possible.

= 3.1.0 =

* Added: a client may identify itself with the address of its metadata document (needs the PHP cURL extension).
* Added: abilities public without mentioning MCP are offered on the settings screen, never selected by default.
* Fixed: the plugin's own abilities are no longer published when hidden in the MCP Access screen of the AI plugin.

= 3.0.0 =

* The OAuth 2.1 server now comes from the pollora/oauth-server library. Clients, tokens, endpoints, filters and the daily clean-up are unchanged: a site that upgrades stays connected.
* Changed: the classes of the server moved out of Pollora\McpConnector\OAuth, and the "Unnamed MCP client" default name is now "Unnamed client".

= 2.0.0 =

* The abilities now come from the pollora/content-abilities library. Ability names, inputs, settings and filters are unchanged.
* Changed: most error codes returned by the abilities are now prefixed content_abilities_ instead of mcp_connector_.

= 1.8.1 =

* Fix: several plugins bundling different versions of pollora/abilities no longer depend on load order; the newest copy serves all of them.

= 1.8.0 =

* Security: open client registration is bounded. Self-registered clients are capped at 100, the endpoint answers 429 past 20 attempts per hour per address and 503 when it cannot register, and a daily sweep removes self-registered clients that never connected within 7 days. Existing clients are kept.
* Security: an authorization code or refresh token presented by another client is refused without being consumed.

= 1.7.0 =

* Security: an OAuth access token now opens the MCP endpoint only. A request that a bearer token alone authenticates is refused (403) on every REST route outside the `mcp` and `wp-abilities` namespaces. Before, a client granted only `read` could write through `wp/v2` as the user who approved it.
* Security: the `read` scope now applies to the abilities of other plugins. A read-only token can no longer call an ability that does not declare `readonly: true`.

= 1.6.1 =

* Security: a read-only OAuth token is no longer ignored when the request also carries a login cookie. The scope of a valid token issued to the signed-in user now applies to the request. Hardening only: the cookie already gave the same user the same rights.

= 1.6.0 =

* Security: `get-posts`, `get-pages` and `get-post` withhold the excerpt and declared meta of a password-protected post from users who cannot edit it.
* Security: `get-post-types` no longer lists protected meta as declared meta, and asks WordPress which meta is protected.
* Security: a menu item's parent must belong to its menu, and `delete-menu-item` can verify the menu it deletes from.
* Fixed: meta, terms and categories are validated before anything is written; meta are written all or nothing.
* Fixed: `categories: []` removes every category on update instead of being ignored.
* Fixed: a nested array posted in the settings lists no longer raises a PHP warning, the diagnostics follow the configuration, and the `claude mcp add` command quotes the URL.

= 1.5.0 =

* Security: `create-post` and `update-post` refuse the publish, future and private statuses without the `publish_posts` capability.
* Security: `get-post` empties the content and excerpt of a password-protected post unless the user can edit it or sends the right `password`.
* Security: creating a term needs `edit_terms` and assigning one needs `assign_terms`; a new tag therefore needs at least the Editor role.
* Security: uploading media to a post, setting a featured image and updating a menu item now check the post, the attachment and the menu involved.
* Security: user search by e-mail, non-public post types, taxonomies and terms are limited to users who may see them.
* Security: the setup assistant's probe link requires a nonce, and an array posted in a settings field is read as empty.
* Fixed: an unknown category is an error before anything is written, and the default category cannot be deleted.

= 1.4.0 =

* Security: the revocation endpoint now authenticates the client (RFC 7009) and only revokes a token issued to it. A client that revoked by sending only the token now receives a 401.
* Security: a refresh token that comes back after it was used revokes every token that descends from it, so a copied token no longer leaves a working chain. A legitimate client that replays a stale refresh token must be authorized again.
* Security: a refresh token presented twice at the same moment is spent once; changes to the stored tokens now run under a lock.
* Security: PKCE challenges and verifiers are bounded to what RFC 7636 allows.
* Fixed: a native client on the IPv6 loopback (`http://[::1]:port/`) could not register.
* Fixed: PHP warnings when a registration or token request carried an array where a string belongs.

= 1.3.0 =

* Added: three filters let a plugin shape the MCP server beyond its tool list. `mcp_connector_server_instructions` replaces the instructions a client reads on `initialize`, and `mcp_connector_server_prompts` and `mcp_connector_server_resources` publish prompts and resources next to the tools. With no callback hooked, nothing changes: the same instructions, no prompts, no resources. Instructions filtered to nothing fall back to the default.
* Changed: the plugin is licensed under the MIT license instead of GPL-2.0-or-later, which stays compatible with WordPress's GPL. Releases up to 1.2.2 keep the license they were published under.

= 1.2.2 =

* Fixed: the fallback notice added in 1.2.1 shipped in English only. It is now translated in all six bundled languages.

= 1.2.1 =

* Fixed: activating the plugin after a Composer install ended in a fatal error, because the bootstrap required a vendor/autoload.php that only the release zip carries. Installing from the zip was never affected.

= 1.2.0 =

First public release.

* 27 MCP tools in six sets, plus curated republishing of abilities registered by other plugins.
* Built-in OAuth 2.1 provider: authorization code flow with mandatory PKCE S256, consent screen, exact redirect URI matching, single-use codes, rotating refresh tokens.
* Three enforcement layers: per-object capabilities, grant scopes, and a site-wide read-only mode.
* Settings screen in six panels, and a four-step setup assistant on a screen of its own.
* An end-to-end connection test that runs the whole OAuth and MCP chain over loopback HTTP and cleans up after itself.
* Health checks that name the two failures which are otherwise invisible: a web server blocking `/.well-known/`, and a missing MCP Adapter.
* German, Spanish, French, Italian, Dutch and Brazilian Portuguese translations of every user-facing string.

== Upgrade Notice ==

= 3.3.0 =
Security hardening, update soon. Tools and settings are unchanged and connected clients stay connected. A redirect URI containing user information or a space is no longer accepted at registration.

= 3.1.1 =
Security release, update now. Then review the Applications list and revoke any write access you do not recognise.

= 3.0.0 =
Nothing to do after updating: connected clients stay connected. Code that used the classes under Pollora\McpConnector\OAuth must use Pollora\OAuthServer.

= 2.0.0 =
Abilities, settings and filters are unchanged. Code that reads ability error codes must expect content_abilities_ prefixes.

= 1.8.1 =
Compatibility with other plugins that bundle pollora/abilities. Nothing to do after updating.

= 1.8.0 =
Security fix. Registration is rate limited and capped at 100. Existing clients are kept and count towards the cap: if registration answers 503, remove unused applications.

= 1.7.0 =
Security fix, update now. An OAuth token no longer works against REST routes other than the MCP endpoint, and a read-only token can no longer call a third-party ability that does not declare itself read-only. Revoke the clients you do not recognise.

= 1.6.1 =
A request that sends both a login cookie and a valid OAuth token for the same user is now limited to the token's scopes. Nothing to do after updating.

= 1.6.0 =
Abilities validate a request before writing and withhold more from protected posts. Setting meta is all or nothing, and `categories: []` now clears the categories instead of being ignored.

= 1.5.0 =
Abilities now check the capabilities of the user behind the token. Publishing needs `publish_posts`, creating a tag needs `edit_terms`, and protected posts need their password. Accounts with the right capabilities are not affected.

= 1.4.0 =
Hardens the OAuth provider. Revoking a token now requires the client to identify itself, a replayed refresh token revokes its whole authorization, and PKCE values must follow RFC 7636. Clients that follow the specifications are not affected.

= 1.3.0 =
New filters for the server instructions, prompts and resources, and the license is now MIT. Nothing to do after updating.

= 1.2.2 =
Translations only. Nothing to do after updating.

= 1.2.1 =
Fixes a fatal error on activation for sites that installed the plugin with Composer.

= 1.2.0 =
First public release.
