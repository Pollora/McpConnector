# Changelog

All notable changes to this project are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## 3.3.0

The tools a client sees are the same 29, in the same groups and with the same read-only mode. No setting, table or option is added, and connected clients stay connected.

### Security

- Takes `pollora/oauth-server` 0.3.1:
  - a redirect URI with a space, a control character, a backslash, a direction mark or user information is refused;
  - direction marks, control characters and zero-width spaces are removed from client names, and the consent screen says that a self-registered client is unverified and where access goes;
  - an authorization code presented a second time revokes the tokens it granted;
  - 30 wrong client secrets from one address for one client are answered 429 for ten minutes;
  - one address keeps at most ten registrations that never connected: the next one replaces its oldest. Behind a reverse proxy, every visitor may share that address.
- A project that installs the plugin with Composer gets this version with `composer update pollora/oauth-server`.
- Takes `pollora/content-abilities` 0.2.3: the abilities that can return text written by others than the site's trusted editors declare `meta.untrusted`. `pollora/adi`, when installed, then holds for a person the writes a run asks for after calling one of them.

### Added

- Each of the writing abilities can say what it would change, without writing, and put it back (`pollora/abilities` 1.3). Removing for good cannot be undone: deleting a term, a media file, a menu item, or a post with `force`. This is a PHP interface for code such as `pollora/adi`, which checks the rights itself before calling it: it adds no MCP tool, no REST route and no screen.

### Fixed

- Backslashes are no longer lost when a post, a term, a menu, a menu item, a media or a meta value is written, block JSON included.
- `create-post` and `update-post` refuse a page template the active theme lacks. It used to be stored, after which every later update of the post failed.
- The date of a draft that has none of its own is read as empty, so an unchanged draft no longer looks changed.

## 3.2.0

### Added

- An ability may name a scope of its own (`meta.oauth_scope`, with `meta.oauth_scope_description`): the consent screen offers it, and a token needs it to call that ability, in place of `write`, reading included. The abilities of `pollora/adi` use `adi:run`: connect an application again to grant it.

## 3.1.1

### Security

- Takes `pollora/oauth-server` 0.2.1: an access token is honoured by REST requests only, the consent screen refuses a request that carries one, and nothing is redirected to a client before the visitor has signed in with an account allowed to connect applications.
- The update does not revoke tokens already issued. Check **Settings → MCP Connector → Applications** and revoke any write access you do not recognise.

## 3.1.0

### Added

- A client may identify itself with the address of its metadata document (OAuth Client ID Metadata Documents), as the Model Context Protocol of 2026-07-28 recommends, through `pollora/oauth-server` 0.2. It follows the « Let clients register themselves » setting; the `mcp_connector_oauth_client_host_allowed` filter decides on hosts. Needs the PHP cURL extension; without it, or behind a WordPress HTTP proxy, such a document is not fetched.
- Abilities that are public without mentioning MCP, such as the `core/*` ones, are now offered on the settings screen. They are never selected by default: some read personal data.
- The settings screen points to the MCP Access screen of the official AI plugin when the site has it.

### Fixed

- This plugin's own abilities are no longer published when the site owner hid them in MCP Access. Abilities of other plugins already followed that choice.
- The dashboard and the notices no longer say that the MCP Adapter is missing from wordpress.org: it is listed there, and they now say how to install it.

## 3.0.0

The OAuth 2.1 server now lives in [`pollora/oauth-server`](https://github.com/Pollora/oauth-server), so a project can run it without this plugin. What a site stores and exposes is unchanged: the clients, access and refresh tokens, the cron hook, the REST namespace `mcp-connector/v1`, the discovery documents and the `mcp_connector_max_registered_clients` and `mcp_connector_registration_rate_limit` filters keep their names, so a site that upgrades stays connected.

### Changed

- **BREAKING**: the classes of `Pollora\McpConnector\OAuth` (`Client`, `ClientRepository`, `TokenRepository`, `Endpoints`, `Scope`, `Pkce`, `OAuthServer`, the controllers and the rest) moved to `Pollora\OAuthServer`, and `Pollora\McpConnector\Http\HttpResponse` and `Support\OptionLock` with them. The plugin sets the server up in `Pollora\McpConnector\OAuth\Provider`.
- A client registered without a name is now called "Unnamed client" instead of "Unnamed MCP client".
- A bearer token used on a route it may not reach now gets "An access token issued by this site only works with the endpoint it was issued for." (the status, 403, and the code are unchanged).

## 2.0.0

The abilities now live in [`pollora/content-abilities`](https://github.com/Pollora/content-abilities), so a project can publish them without this plugin. Ability names, category slugs, input schemas, settings, the OAuth server and the four `mcp_connector_*` filters are unchanged, and third-party groups keep implementing `Pollora\McpConnector\Abilities\AbilityGroup`.

### Changed

- **BREAKING**: errors returned by the abilities are coded `content_abilities_not_found`, `content_abilities_forbidden`, `content_abilities_invalid_input` and `content_abilities_wordpress_error` instead of `mcp_connector_*`. The refusal of a write to a read-only token is still `mcp_connector_forbidden`.
- **BREAKING**: the classes under `Pollora\McpConnector\Abilities\Group` and `Pollora\McpConnector\Formatting`, and `Support\PostTypes`, moved to `Pollora\ContentAbilities\Adapter\Out\WordPress`. `AbilityDefinition`, `AbilityCategory` and `AbilityGroup` keep their names here as aliases; `AbilityCategory` no longer has `label()`, `description()` or `toPackageCategory()`.

## 1.8.1

Released 2026-12-16.

### Fixed

- The bundled `pollora/abilities` now takes part in version arbitration (requires 1.1.0): when several plugins carry their own copy, the newest one serves all of them, whatever the load order.

### Changed

- Development only: the QA-05 job (API compatibility check) no longer fails on the WordPress constants `HOUR_IN_SECONDS` and `DAY_IN_SECONDS` that the tool cannot read; `.roave-backward-compatibility-check.xml` lists the four exact messages and is not shipped
- Development only: `antecedent/patchwork` 2.2.6 or later is required (it holds antecedent/patchwork#235), so that a mutation score is not computed from broken test runs

## 1.8.0

Released 2026-11-26.

### Security

- **Open dynamic client registration is bounded** (#63). `POST .../register` is
  unauthenticated, hashed a secret and rewrote the whole `mcp_connector_oauth_clients`
  option, read on every OAuth request, with no lock and no limit: a loop of
  requests grew it without end. Now the clients that register themselves are
  capped (100 by default, filter `mcp_connector_max_registered_clients`); the
  endpoint answers `429` with `Retry-After` past 20 attempts per hour and per
  `REMOTE_ADDR` (filter `mcp_connector_registration_rate_limit`,
  `['limit' => 20, 'window' => 3600]`, a limit of 0 switches it off); and changes
  to the client option are made under `OptionLock`, as tokens are. Only a client
  that never connected is removed automatically: by the daily sweep once it is
  older than 7 days, or, oldest first, to make room at the cap. Clients created by
  an administrator are never counted nor purged. Registration stays open by default.
- **A client is checked before a code or refresh token is consumed** (#64).
  A client presenting another client's authorization code or refresh token used
  to spend it before being refused; a refresh token spent that way was then
  taken for a replay when its owner next presented it, which revoked the whole
  authorization. The `client_id` is now compared first (under the token lock for
  a refresh token) and the other client's grant is left untouched. The code's
  deletion decides the winner of two concurrent redemptions.

### Upgrade notes

- **No existing client is removed by the update.** Whether a client registered
  before this release ever connected was not recorded, so none of them is purged,
  by age or at the cap. They still count towards the cap of 100: a site that
  already holds that many self-registered clients answers new registrations with
  `503 temporarily_unavailable` until an administrator removes some (Settings,
  MCP Connector, Applications; removing a client revokes its tokens) or raises
  the cap with `mcp_connector_max_registered_clients`.
- A client that has been issued a token is likewise never removed automatically,
  even after its tokens expire or are revoked. A client that registered after the
  update and waited more than a week to ask for consent must register again.
- `POST .../register` can now answer `429` (20 attempts per hour per address,
  refused attempts with an invalid body included) or `503`. Behind a reverse proxy
  that does not restore `REMOTE_ADDR`, every caller shares one allowance. The
  connection test registers through this endpoint when self-registration is open,
  so it counts too. Open registration itself is not disabled by default; turning
  it off by default would be a breaking change, proposed for the next major version.
- A code or refresh token presented by another client is still answered
  `invalid_grant`, but one message now covers unknown, expired, used and foreign
  grants. A spent refresh token presented by another client no longer revokes its
  lineage; presented by its own client it still does.

## 1.7.0

### Security

- **A bearer token opens the MCP endpoint only, not the whole REST API.** The
  scope of a token was enforced by the abilities alone, while the token
  authenticated the user on every REST route: a client granted only `read`
  could write through `wp/v2` (create posts, change users, install plugins) as
  the user who approved it. A request that a bearer token alone authenticates
  is now refused (403) outside the `mcp` and `wp-abilities` namespaces.
- **The `read` scope now applies to the abilities of other plugins.** An
  ability published by another plugin and selected for the MCP server used its
  own permission callback, which ignores scopes, so a read-only token could call
  one that writes. Every ability that does not claim `readonly` in its
  annotations is wrapped, as it is registered (`wp_register_ability_args`), with
  the same scope check as the plugin's own.

### Upgrade notes

- A client that used its access token against REST routes other than the MCP
  endpoint must use the MCP endpoint, or a login session, instead.
- A read-only token can no longer call a third-party ability that does not
  declare `readonly: true`.

## 1.6.1

### Security

- **A read-only token is no longer ignored when the request also carries a
  login cookie.** The bearer authenticator returned as soon as WordPress had
  resolved a user from the cookie, so the scopes of the token sent along were
  never recorded, and a request with no recorded scope is treated as
  unrestricted: a client holding a read-only token could write through the same
  user's session. The scope of a valid token issued to the user already
  resolved is now applied to the request. A token issued to another user, or an
  unknown, expired or revoked one, changes nothing. This is a hardening: the
  request was already authenticated as that user, and the cookie, which also
  needs a REST nonce, gave the same rights without the token.

### Upgrade notes

- A request that sends both a login cookie and a valid bearer token for the
  same user is now limited to the token's scopes. Clients that send only the
  token, or only the cookie, are not affected.

## 1.6.0

The abilities are stricter about what they write and what they reveal, and the
settings screens tolerate malformed input. A new optional `menu` argument on
`delete-menu-item` is the only addition; the **Upgrade notes** list what a
client may notice.

### Security

- **Password-protected posts keep their excerpt and meta to themselves.**
  `get-posts` and `get-pages` empty the excerpt of a protected post for a user
  who cannot edit it and add a `password_protected` field; `get-post` withholds
  its declared meta in the same case as its content and excerpt.
- **Protected meta is never described as writable.** `get-post-types` asks
  `is_protected_meta()` instead of treating every key that starts with `_` as
  protected, and no longer lists protected meta under `declared_meta`, public
  types included.
- **A menu item's parent must belong to its menu.** `add-menu-item` and
  `update-menu-item` refuse a `parent` outside the menu (400), and an item
  cannot be its own parent. `delete-menu-item` accepts an optional `menu`: if
  it is given and unknown, or the item is not in it, the answer is 404.

### Fixed

- **Nothing is written before the whole request is validated.** Meta are
  checked (declared, `edit_post_meta`) before the post is saved, and written
  all or nothing, where the allowed keys used to be written and only the
  others reported. When the per-field capability can only be checked on an
  existing post, a refused creation deletes the post it has just created.
  `set-post-terms` with `create_missing` removes the terms it created if
  WordPress refuses one of them.
- **`categories: []` removes every category** on `update-post`; it used to be
  ignored. On creation, an empty list still leaves the default category.
- A nested array posted in `enabled_groups`, `addressable_post_types` or
  `external_abilities` is ignored instead of raising `Array to string
  conversion`.
- The diagnostics are computed per configuration: a request that evaluates two
  different configurations no longer gets the first answer back.
- The `claude mcp add` command shown in the setup guides puts the URL in single
  quotes, escaped for a POSIX shell.

### Upgrade notes

- A client that sets meta in one call now gets all of them or none; a refused
  key fails the whole call.
- A client that sent `categories: []` to leave categories alone will now clear
  them. Omit the key instead.
- `get-posts`, `get-pages` and `get-post` return `password_protected` for
  protected posts; `get-post` returns `meta: []` when it withholds the post.

## 1.5.0

The abilities now check what the user behind the token may do, object by
object, where before some checked only the role. A site whose clients use an
account with the right capabilities is not affected; the **Upgrade notes** list
what a client with a narrower account may notice.

### Security

- **Posts: publishing needs `publish_posts`.** `create-post` and `update-post`
  refuse the `publish`, `future` and `private` statuses with a 403 when the user
  lacks that capability. On an update, only a change of status is checked.
- **Posts: a protected post no longer leaks.** `get-post` reports
  `password_protected` and accepts a `password`. Without the right to edit the
  post or the right password, the content and the excerpt come back empty.
- **Terms: creating needs `edit_terms`, assigning needs `assign_terms`.** A new
  tag therefore needs at least the Editor role.
- **Media and menus: the target is checked.** `upload-media-from-url` with a
  `post_id` requires `edit_post` on it, `set-featured-image` requires `read_post`
  on the attachment, and `update-menu-item` refuses an item that is not in the
  menu given (404).
- **Users and types: exposure is limited.** Without `edit_users`, searching users
  by e-mail returns nothing. `get-post-types` and `get-taxonomies` with
  `public_only=false` are filtered by capability, and `get-terms` on a
  non-public taxonomy without `manage_terms` answers 403.
- **Admin: an array posted in a settings field is read as empty**, and the
  `?probe` link of the setup assistant and the dashboard requires a nonce. A link
  typed by hand or bookmarked no longer starts the probe.

### Fixed

- An unknown category is an error raised before anything is written; it used to
  be ignored silently.
- `delete-term` refuses the default category (400).

### Upgrade notes

- A client whose account lacks `publish_posts` can no longer publish, schedule
  or make a post private; it can still save drafts.
- Creating a tag now needs `edit_terms`: a Contributor account cannot do it
  through the connector, although WordPress itself allows it.
- A client that reads protected posts must send their `password`, or use an
  account that can edit them.

## 1.4.0

The OAuth provider is hardened. A client that follows the specifications is not
affected; the three changes under **Upgrade notes** are the ones a client that
does not may notice.

### Security

- **The revocation endpoint authenticates the client** (RFC 7009 section 2.1).
  It revoked any token it was given, for anyone: a token could be revoked by
  whoever held it or guessed it, and one client could revoke another's. The
  client now authenticates as it does at the token endpoint, and only a token
  issued to it is revoked. The answer is the same `200` for another client's
  token or an unknown one, so the endpoint cannot be used to probe for tokens.
  The authorization server metadata lists `revocation_endpoint_auth_methods_supported`.
- **A refresh token that comes back after it was used revokes everything that
  descends from it.** The code refused the token but left the pair that had
  replaced it valid, so whoever copied a refresh token and used it first kept a
  working chain. Every pair now carries a lineage, a spent refresh token is
  remembered for up to seven days, and presenting it again revokes the whole
  lineage (OAuth 2.0 Security BCP section 4.14).
- **A refresh token presented twice at the same moment is spent once.** Tokens
  of one kind are kept in a single option, and each change read it, edited it and
  wrote it back with nothing in between, so two simultaneous requests could both
  succeed and a token revoked a moment earlier could come back. Changes now run
  under a lock taken in the options table. If the lock cannot be taken in time a
  refresh token is refused and kept, never accepted unchecked.
- **PKCE values are bounded to what RFC 7636 allows.** A code challenge must be
  exactly 43 base64url characters, a code verifier 43 to 128 characters from
  `A-Z a-z 0-9 - . _ ~`. An oversized challenge used to be stored as it came.

### Fixed

- **A native client on the IPv6 loopback could not register.** `http://[::1]:8080/cb`
  was refused with `invalid_redirect_uri`, because the host reaches the check
  with its brackets. It is now compared as an address, so the long form of the
  loopback is accepted too, and `[localhost]` or another address is not.
- **PHP warnings on requests that need no authentication.** A registration
  request, or a call to the token endpoint, carrying an array where a string
  belongs raised `Array to string conversion`. Such a value is now read as absent.
- A revocation no longer carries forward entries of the token options that are
  not records at all; the purge of expired tokens already dropped them.

### Upgrade notes

- A client that revokes a token by sending only `token`, with no `client_id` and
  no `Authorization` header, now receives `401 invalid_client` and the token
  stays valid. Clients that follow RFC 7009 already identify themselves.
- A client that presents a refresh token it has already used, a retry that raced
  a response it never received for example, loses its whole authorization and
  must be authorized again. Before, it received `invalid_grant` and could carry
  on with the newer pair it held.
- A client whose PKCE challenge or verifier is outside the RFC 7636 ranges is
  refused. Standard base64 with `+`, `/` or `=` is not base64url.

## 1.3.0

### Added

- **The server instructions, prompts and resources are filterable.** A plugin
  building a guided workflow on this server can now replace the instructions a
  client reads on `initialize` (`mcp_connector_server_instructions`) and publish
  prompts and resources next to the tools (`mcp_connector_server_prompts`,
  `mcp_connector_server_resources`). The defaults are unchanged: the same
  instructions, no prompts, no resources. Instructions filtered to nothing fall
  back to the default.

### Changed

- The plugin is licensed under the MIT license instead of GPL-2.0-or-later,
  which stays compatible with WordPress's GPL. Releases up to 1.2.2 keep the
  license they were published under.

## 1.2.2

### Fixed

- The fallback notice 1.2.1 added shipped in English only: it reached the
  catalogues after that release was cut. All six locales carry it now.

## 1.2.1

### Fixed

- **Activating the plugin after a Composer install fataled the site.** The
  bootstrap required `vendor/autoload.php` unconditionally, and that directory
  exists only in the release zip: installed as a Composer package the file is
  absent, so activation ended in a fatal error and the site answered 500. The
  autoloader is now required only when it is there — a Composer install already
  has this package's PSR-4 mapping, and `pollora/abilities` with it, in the
  consuming project's autoloader. If neither source produced the classes the
  dashboard says so instead of fataling.

## 1.2.0

### Changed

- The Abilities API primitives now come from [`pollora/abilities`](https://github.com/Pollora/abilities)
  instead of being carried here. The ability model, the JSON Schema builder, the
  typed input reader, the behaviour hints and the two registration adapters moved
  out; `AbilityRegistry` now decides *what* to publish and under which name while
  the package decides *how* and *when*.
- What stays in the plugin is the policy the package deliberately has no opinion
  about: the configurable ability namespace, read-only mode, OAuth scope
  enforcement, and which groups a site has enabled. `AbilityGroup` and
  `AbilityDefinition` are unchanged as an extension point, except that a write
  now declares a `Behaviour` where it declared `Annotations`.
- **No tool contract changed.** Every one of the 29 registered abilities produces
  the same label, description, category, behaviour hints and input schema as
  before, verified by diffing the generated schemas across the refactor.

### Removed

- `Abilities/Schema.php`, `Abilities/Input.php` and `Abilities/Annotations.php`,
  superseded by their equivalents in the package. Anything extending this plugin
  through `mcp_connector_ability_groups` should import
  `Pollora\Abilities\Domain\Schema\SchemaBuilder`,
  `Pollora\Abilities\Domain\Model\Input` and
  `Pollora\Abilities\Domain\Model\Behaviour` instead.

## 1.2.0

First public release. Versions 1.0.0 and 1.1.0 existed, but only ever ran on one
site and were never distributed; there is nothing for a user of this plugin to
upgrade from, so the history starts here.

### Added

- **27 MCP tools in six sets** — posts and pages, taxonomies and terms, media
  library, navigation menus, users (off by default), and site information. Each
  carries its own JSON Schema and behaviour annotations, and each set switches on
  and off independently. Tools are published individually rather than behind a
  generic discover-then-execute pair, so a client sees every tool and its schema
  in its first `tools/list`.
- **Curated republishing of third-party abilities.** Abilities registered by
  other plugins can be published through the same connector, selected one by one
  rather than per plugin — the interesting line runs *inside* a provider, and
  nothing in the Abilities API separates "sets a value" from "rewrites the
  content model". Anything explicitly annotated read-only is offered by default;
  anything else, including abilities that annotate nothing, is not.
- **A built-in OAuth 2.1 provider**: authorization code flow with mandatory PKCE
  S256, a real consent screen, exact redirect URI matching, single-use codes
  deleted before validation, and rotating refresh tokens. Client secrets are
  stored as password hashes, tokens and codes as SHA-256 digests.
- **Three independent enforcement layers**: per-object capabilities, grant
  scopes, and a site-wide read-only mode that stops write tools being registered
  at all.
- **A settings screen in six panels** — Dashboard, Connect, Tools, Security,
  Applications, Advanced — and a **four-step setup assistant** on a screen of its
  own, which the plugin opens on until some client holds a live access token.
- **An end-to-end connection test.** Seven steps over real loopback HTTP:
  discovery, registration, consent, approval, token, `initialize`, `tools/list`
  — then deletion of the throwaway client and token it created, reported as a
  step rather than done silently.
- **Health checks that name the two invisible failures**: a web server blocking
  `/.well-known/`, where RFC 8414 and RFC 9728 pin the discovery documents, and a
  missing MCP Adapter. Each check carries the literal change that fixes it.
- German, Spanish, French, Italian, Dutch and Brazilian Portuguese translations
  of every user-facing string.

### Changed

- **`Requires Plugins: mcp-adapter` was removed**, in preparation for the plugin
  directory. The header gates activation correctly, but the "Install now" link
  WordPress offers for a missing dependency queries wordpress.org, where the
  adapter is not — anyone installing from the directory would meet a refusal to
  activate followed by a link that leads nowhere. A dead end is worse than a
  missing guard rail.

  The cost is worth stating: WordPress no longer refuses to deactivate the
  adapter while this plugin runs, so deactivating it silently removes the MCP
  endpoint and drops every connected client. The dashboard check named "MCP
  Adapter" is where that becomes visible.
- **The text domain is now `amphibee-mcp-connector`**, matching the intended
  directory slug. Language packs from translate.wordpress.org are keyed on the
  slug, so a domain that differs from it receives nothing. The settings URL, the
  MCP server identifier, the hook prefix and the option keys are unchanged.
