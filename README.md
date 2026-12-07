Analytics (module for Omeka S)
==============================

> __New versions of this module and support for Omeka S version 3.0 and above
> are available on [GitLab], which seems to respect users and privacy better
> than the previous repository.__

[Analytics] is a module for [Omeka S] that counts views of pages and downloads
of files by visitors. It allows to know the most popular resources and the most
viewed pages. It provides useful infos on visitors too (language, referrer,
user agent...).

So this is an analytics tool like [Matomo] (open source), [Google Analytics]
(proprietary, no privacy) and other hundreds of such [web loggers].

It has some advantages over them:
- simple to manage (a normal module, with same interface);
- adapted (statistics can be done by resource and not only by page);
- integrated, so statistics can be displayed on any page easily;
- informative (query, referrer, user agent and language are saved; all
  statistics can be browsed by public);
- count of direct download of files;
- full control of produced data;
- respect of privacy by default.

On the other hand, some advanced features are not implemented, especially
a detailed board with advanced filters. Furthermore, many analytics on the
users are not available. So the two tools may be needed according to your needs.

Logs and data can be exported as a spreadsheet. All the visitors hits are stored
in the database and can be exported via sql to a spreadsheet like [LibreOffice]
or another specialized statistic tool, where many statistics can be calculated.

Of course, you must respect privacy of users and visitors.

This module was a part of module [Statistics]. Since version 3.4.12, the module
has been split into two modules: [Analytics] for web analytics (this module),
and [Statistics], for internal statistics about resources (counts by date, site,
value, etc.).


Installation
------------

### Module

See general end user documentation for [installing a module].

The module [Common] must be installed first.

The module uses an external library, so use the release zip to install it, or
use and init the source.

* From the zip

Download the last release [Analytics.zip] from the list of releases, and
uncompress it in the `modules` directory.

* From the source and for development

If the module was installed from the source, rename the name of the folder of
the module to `Analytics`, go to the root module, and run:

```sh
composer install --no-dev
```

### Upgrade from module Statistics (before 3.4.12)

If you were using the module Statistics before version 3.4.12, install Analytics
first. The existing tables (`hit` and `stat`) will be automatically detected and
reused by Analytics, so no data is lost. Then upgrade Statistics.

### Configuration of the web server

Without a rewrite rule, the web server (Apache or Nginx) serves files directly,
bypassing Omeka entirely. You **must** configure the web server to redirect file
requests to the module so it can count downloads before serving a file.

#### Automatic management of .htaccess

The module can **automatically** manage the Apache rewrite rule in the root
`.htaccess` file. On installation, a rule tracking downloads of `original`
files is written automatically.

The configuration form (admin > modules settings) provides:

- File type checkboxes: select which standard derivative types to track among
  `original`, `large`, `medium` and `square`.
- Custom types field: add extra path segments separated by spaces, for example
  `mp3 mp4 webm ogg pdf` when using module [Derivative Media].

When you save the configuration, the module inserts or updates a managed block
in the `.htaccess`:

```apache
# Module Analytics: count downloads.
# This rule is automatically managed by the module.
RewriteRule "^files/(original)/(.*)$" "download/files/$1/$2" [NC,L]
```

The block is identified by its marker comment, so the module can update or
remove it without affecting the rest of the file.

**When the `.htaccess` is not writable**, the module cannot modify it. In that
case the rule to add or remove is displayed in the configuration form so you can
apply it manually.

##### Legacy rules

If the module detects a rewrite rule that was written manually (without the
marker comment), it is treated as a legacy rule. A warning is displayed with the
detected file types. Saving the configuration converts the legacy rule into the
managed format automatically.

##### Compatibility with module Access

The module is compatible with the module [Access] for file access control.
The Analytics rule and the Access rule coexist: file types covered by Access
(typically `original`, `large`) are tracked through the Access dispatch, while
remaining types selected in Analytics settings (e.g. `medium`, `square`, custom
types like `mp3`, `pdf`) keep their own Analytics rewrite rule pointing to
`/download/`.

When the Analytics settings are saved, the module computes the difference
between requested types and types covered by Access. Only the difference is
written to the Analytics `.htaccess` rule. A notice is displayed listing the
types absorbed by Access.

**Important**: do not keep a `/download/` rule for a type already covered by
Access. The `/download/` route does not check access rights, so a private file
would become public. The module enforces this automatically by skipping any
type already in the Access rule.

When Access is uninstalled, it automatically converts its `.htaccess` rule into
an Analytics download rule if the module is active, so download tracking
continues seamlessly.

##### Reverse proxy / real client IP

When the server sits behind a reverse proxy (Nginx, HAProxy, Varnish,
Cloudflare, AWS ALB, etc.), `REMOTE_ADDR` is the proxy IP rather than the
visitor IP. The real client IP is forwarded through `X-Forwarded-For` or
`X-Real-IP`.

The headers are read only when the request comes from a trusted reverse proxy,
since any client can forge them. The trusted proxies are set in the main
settings (section Security), managed by the module [Common], and the client ip
is the first ip from the right of `X-Forwarded-For` that is not a trusted
proxy. When the list is empty, the proxies with a private or loopback address
are trusted. A proxy on the same machine, that connects with the address of the
server (for example Caddy in front of Apache on a shared hosting), is always
trusted for the hits.

The settings page warns when proxy headers come from a peer that is not a
trusted proxy.

If Apache uses `mod_remoteip`, `REMOTE_ADDR` is already replaced with the
real client IP at the web server level; the trusted proxies can stay empty.

#### Manual Apache configuration

If you prefer to configure Apache manually, or if the `.htaccess` is not
writable, add the following lines in the `.htaccess` at the root of Omeka, just
after `RewriteEngine On`:

```apache
# Module Analytics: count downloads.
RewriteRule "^files/(original)/(.*)$" "download/files/$1/$2" [NC,L]
```

You can track large files too, but this is not recommended, because in the
majority of themes, hits may increase even when a simple page is opened.
Nevertheless, it may be required when you control access with module [Access].

If you use module [Derivative Media], don't forget to add the derivative types
to the rule:

```apache
RewriteRule "^files/(original|large|mp3|mp4)/(.*)$" "download/files/$1/$2" [NC,L]
```

In case of some issues in Apache or with an internal proxy, you can use (the use
of http is not insecure, because the redirect is internal):

```apache
RewriteRule "^files/(original)/(.*)$" "http://%{HTTP_HOST}/download/files/original/$1" [NC,L]
```


Usage
-----

### Browse analytics

A summary of analytics is displayed at `/admin/analytics`.

Lists of analytics by page, by resource or by field are available too. They can
be ordered and filtered by anonymous / identified users, resource types, etc.

These pages can be made available to authorized users only or to all public.

### Displaying some analytics in the theme

Analytics of a page or resource can be displayed on any page via three mechanisms.

#### Events

An option allows to append the analytics automatically on some resource `show`
and `browse` pages via the events. Just enable them through the module [Blocks Disposition].

#### Helper "analytics"

The helper `analytics` can be used for more flexibility:

```php
echo $this->analytics()->positionResource($resource);
echo $this->analytics()->textPage($currentUrl);
```

#### Shortcodes

Shortcodes are available through the module [Shortcode].

Some illustrative examples:

```
[stat]
[stat_total url="/login"]
[stat_total resource="items"]
[stat_total resource="items" id=1]
[stat_position]
[stat_position url="/item/search"]
[stat_position resource="item_sets" id=1]
[stat_vieweds]
[stat_vieweds type="none"]
[stat_vieweds sort="last" type="items"]
[stat_vieweds sort="most" type="download" number=1]
```

Arguments for Omeka Classic were adapted for Omeka S.

All arguments are optional. Arguments are:
* For `stat_total` (alias of `stat`) and `stat_position`
  - `type`: If "download", group all downloaded files linked to the specified
  resource (all files of an item, or all files of all items of a).
  Else, the type is automatically detected ("resource" if a resource is set,
  "page" if an url is set or if nothing is set).
  - `resource` (Omeka classic: `record_type`): one or multiple Omeka resource
  type, e.g. "items" or "item_sets", or "media". By default, a viewed resource
  is counted for each hit on the dedicated page of a resource, like "/item/xxx".
  Alternatively, the url can be used (with the argument `url`, but to count the
  downloaded files, this is an obfuscated one except if [Archive Repertory] is
  used.
  - `id` (Omeka classic: `record_id`): the identifier of the resource (not the
  slug if any). It implies one specific `resource` and only one. With
  `stat_position`, `id` is required when searching by resource.
  - `url`: the url of a specific page. A full url is not needed; a partial Omeka
  url without web root is enough (in any case, web root is removed
  automatically). This argument is used too to know the total or the position of
  a file. This argument is not used if `resource` argument is set.

* For `stat_vieweds`
  - `type`: If "page" or "download", most or last viewed pages or downloaded
  files will be returned. If empty or "all", it returns only pages with a
  dedicated resource. If "none", it returns pages without dedicated resource. If
  one or multiple Omeka resource type, e.g. "items" or "item_sets", most or last
  resources of this resource type will be returned.
  - `sort`: can be "most" (default) or "last".
  - `page`: page number to return (the first one by default).
  - `number`: number of resources to return (10 by default).

The event and the helper return the partial from the theme.

`stat_total` and `stat_position` return a simple number, surrounded by a
`span` tag when shortcode is used.
`stat_vieweds` returns an html string that can be themed.


Notes
-----

- Hits of anonymous users and identified users are counted separately.
- Only pages of the public theme are counted.
- Reload of a page generates a new hit (no check).
- IP is anonymous by default. It can be hashed with a secret salt of the site or
  truncated (first parts of the ipv4 or of the ipv6 groups) for privacy purpose.
- The requests of a file by the same visitor (same ip, user agent and language)
  within a configurable number of minutes count as a single hit, so the probe,
  the ranges of an audio or video file, the preload of a player and the replays
  are not counted many times. Head requests are not counted.
- The view of an image is its `info.json`. The requests of the regions of the
  images (tiles) are not counted as hits. An option allows to aggregate them,
  like the played parts of the audio and video files, by month in the table
  `analytics_segment`, to get a heat map of the most viewed zones.
- The hits of the past versions can be cleaned once with the task "Analytics:
  Clean hits", available as a checkbox in the main settings and in the module
  [Easy Admin]: it deduplicates the hits of files, removes the hits of the
  regions of the images and of the technical requests (checks of rights, bot
  challenge), and rebuilds the statistics. The removed hits are archived in the table
  `hit_duplicate`, to check then to empty, or to restore.
- The [digital objects] are counted like the items and the media.
- The technical pages and the machine requests (feeds, api, sitemaps, login…)
  are not counted in the hits, but by day and by path in the summary of the
  robots. Their paths are set in the main settings, with the same syntax as the
  exception paths of the module [Bot Challenge].
- The robots are not counted in the hits, but their requests are counted by day
  in a separate table, and the summary displays them for the last 30 days: the
  challenges of the module [Bot Challenge] without answer and the robots that
  declare themselves in their user agent, with their name. It is an estimation
  of requests, not of robots, and the robots that solve the challenge or that
  use a path excluded from it are not detected.
- The most frequent referrers, queries, browsers and languages are computed on
  the hits, so the summary is limited to the last 30 days, like the page by
  field by default (a period can be set in its form).
- On upgrade, the indexes of the tables of hits and stats are updated in a
  background job. It can be run again with the task "Analytics: Update indexes"
  of the module [Easy Admin], for example after a direct import of old tables.
- Currently, screen size is not detected.


TODO
----

- [ ] Fixme: stats by value is wrong when a property has duplicate values for a resource (so fix it or warn about deduplicating values regularly (module BulkEdit)).
- [x] Fix and finalize statistics for public side and shortcodes.
- [ ] Replace public statistics pages by a block and remove public routes.
- [ ] Statistics for api.
- [ ] Derive the salt of the hashed ips from the omeka secret key when available.
- [x] Add summary in public side.
- [ ] Move some options to site settings.
- [x] Store the site id in hits.
- [ ] Store the site id in stats and update all stats and queries.
- [x] Add stats by site.
- [ ] Check CleanUrl.
- [ ] Merge the stats page/download and resource.
- [ ] Improve rights to read/create or filter visitors data on api.
- [x] Move all statistics methods from Stat and Hit models to Statistic Helper?
- [ ] Improve stats by item sets and move to helper Statistic.
- [ ] Enlarge item sets to any resource (item for media, periods, item set tree).
- [ ] Add tests.
- [ ] Add stored generated index (year, month, day, hour) (doctrine 2.11, so Omeka 4).
- [ ] Add a table to store search (q, fulltext_search, others?).
- [ ] Include the right sidebar search form (the one used in site resources and pages) in by-value statistics.


Warning
-------

Use it at your own risk.

It’s always recommended to backup your files and your databases and to check
your archives regularly so you can roll back if needed.


Troubleshooting
---------------

See online issues on the [module issues] page on GitLab.


License
-------

This module is published under the [CeCILL v2.1] license, compatible with
[GNU/GPL] and approved by [FSF] and [OSI].

This software is governed by the CeCILL license under French law and abiding by
the rules of distribution of free software. You can use, modify and/ or
redistribute the software under the terms of the CeCILL license as circulated by
CEA, CNRS and INRIA at the following URL "http://www.cecill.info".

As a counterpart to the access to the source code and rights to copy, modify and
redistribute granted by the license, users are provided only with a limited
warranty and the software’s author, the holder of the economic rights, and the
successive licensors have only limited liability.

In this respect, the user’s attention is drawn to the risks associated with
loading, using, modifying and/or developing or reproducing the software by the
user in light of its specific status of free software, that may mean that it is
complicated to manipulate, and that also therefore means that it is reserved for
developers and experienced professionals having in-depth computer knowledge.
Users are therefore encouraged to load and test the software’s suitability as
regards their requirements in conditions enabling the security of their systems
and/or data to be ensured and, more generally, to use and operate it in the same
conditions as regards security.

The fact that you are presently reading this means that you have had knowledge
of the CeCILL license and that you accept its terms.


Copyright
---------

* Copyright Daniel Berthereau, 2014-2026 (see [Daniel-KM] on GitLab)


[Analytics]: https://gitlab.com/Daniel-KM/Omeka-S-module-Analytics
[Omeka S]: https://omeka.org/s
[Statistics]: https://gitlab.com/Daniel-KM/Omeka-S-module-Statistics
[Matomo]: https://matomo.org
[Google Analytics]: https://www.google.com/analytics
[web loggers]: https://en.wikipedia.org/wiki/List_of_web_analytics_software
[LibreOffice]: https://www.documentfoundation.org
[Statistics for Omeka Classic]: https://gitlab.com/Daniel-KM/Omeka-plugin-Stats
[Common]: https://gitlab.com/Daniel-KM/Omeka-S-module-Common
[Analytics.zip]: https://gitlab.com/Daniel-KM/Omeka-S-module-Analytics/-/releases
[Advanced Search]: https://gitlab.com/Daniel-KM/Omeka-S-module-AdvancedSearch
[Shortcode]: https://gitlab.com/Daniel-KM/Omeka-S-module-Shortcode
[Archive Repertory]: https://gitlab.com/Daniel-KM/Omeka-S-module-ArchiveRepertory
[Access]: https://gitlab.com/Daniel-KM/Omeka-S-module-Access
[Derivative Media]: https://gitlab.com/Daniel-KM/Omeka-S-module-DerivativeMedia
[Blocks Disposition]: https://gitlab.com/Daniel-KM/Omeka-S-module-BlocksDisposition
[Easy Admin]: https://gitlab.com/Daniel-KM/Omeka-S-module-EasyAdmin
[Bot Challenge]: https://gitlab.com/Daniel-KM/Omeka-S-module-BotChallenge
[digital objects]: https://gitlab.com/Daniel-KM/Omeka-S-module-DigitalObject
[installing a module]: https://omeka.org/s/docs/user-manual/modules/
[module issues]: https://gitlab.com/Daniel-KM/Omeka-S-module-Analytics/-/work_items
[CeCILL v2.1]: https://www.cecill.info/licences/Licence_CeCILL_V2.1-en.html
[GNU/GPL]: https://www.gnu.org/licenses/gpl-3.0.html
[FSF]: https://www.fsf.org
[OSI]: http://opensource.org
[MIT]: https://github.com/sandywalker/webui-popover/blob/master/LICENSE.txt
[GitLab]: https://gitlab.com/Daniel-KM
[Daniel-KM]: https://gitlab.com/Daniel-KM "Daniel Berthereau"
