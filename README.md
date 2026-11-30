# VELA Art Space - wireframe

PHP + HTML + CSS + JavaScript site with a MySQL database (Laragon / phpMyAdmin).

## Set up the database (phpMyAdmin, Laragon)

1. Start Laragon (Apache + MySQL). Put this folder in `D:\laragon\www\Projek`.
2. Open phpMyAdmin (`http://localhost/phpmyadmin`, user `root`, empty password).
3. Click **Import** -> choose `database/vela_artspace.sql` -> **Import**. This creates the database `vela_artspace` with every table and the starting content.
   (Importing again resets everything back to the starting content.)
4. Open `http://localhost/Projek/pages/home.php`.

If your MySQL uses another user, password or port, change `includes/db_config.php`.
Without phpMyAdmin you can also run `php database/install.php` from this folder.

### Fresh install or upgrade?

- **Fresh install (no `vela_artspace` database yet, or you don't mind losing its data):** import `database/vela_artspace.sql` as described above. It is `schema.sql` + `seed.sql` in one file and creates all 21 tables. **It deletes and re-creates the tables, so never import it into a database whose data you want to keep.**
- **Existing database you want to keep:** do NOT re-import `vela_artspace.sql`. First check what the database has. In phpMyAdmin select `vela_artspace` -> **SQL** and run this (it only reads):

      SELECT table_name FROM information_schema.tables WHERE table_schema = 'vela_artspace' ORDER BY table_name;

  A complete database has these 19 tables: `admin_activity_logs`, `artist_follows`, `artists`, `artwork_likes`, `artworks`, `chat_hidden`, `chat_messages`, `collection_artworks`, `collections`, `comments`, `conversations`, `event_schedules`, `events`, `pictures`, `reports`, `showcase_likes`, `showcases`, `submission_feedback`, `users`.
  - All 19 listed: nothing to install.
  - Only some of `admin_activity_logs`, `submission_feedback`, `collections`, `collection_artworks` are missing: run `database/upgrade_from_14.sql` once (select `vela_artspace` -> **Import**). It only uses `CREATE TABLE IF NOT EXISTS`, so it adds the missing tables and never touches existing data.
  - Any other table is missing (or an old `messages` / `message_replies` table is still there): the database is from an older version. Don't import anything yet; compare it with `database/schema.sql` first (`upgrade_from_7.sql` only covers #7 -> #8).

Demo logins (change or delete them before the site goes online):

| Account | Email | Password |
|---|---|---|
| Admin | `admin@vela.test` | `Admin1234` |
| Normal user (Alya) | `alya@vela.test` | `User1234` |
| Normal user (Nadia) | `nadia@vela.test` | `User1234` |
| Every artist, e.g. Makoto | `makoto@vela.test` (username as a slug, `@vela.test`) | `Artist1234` |

Every artist already in the gallery has their own account (see **Users**). Ralph Edwards (`ralph@vela.test`) uses `User1234`.

New people can register on the Sign up page.

## The database rules

- **One picture, one place.** Every picture file is a row in `pictures`, and its `path` is UNIQUE, so the same file can never be used on the home page, New page or any other page. Each item has only one picture row too.
- **Every artwork has an artist.** `artworks.artist_id` is NOT NULL and points to `artists`. An artist who still has artworks can't be deleted. Showcases follow the same rule.
- **Like** an artwork or showcase (the heart) -> saved in `artwork_likes` / `showcase_likes` -> shown in **Saved artworks** on your profile.
- **Follow** an artist -> saved in `artist_follows` -> shown in **Following** on your profile.
- **Schedule** an event -> saved in `event_schedules` -> shown in **Scheduled events** on your profile.
- Comments are saved in `comments`. Passwords are stored hashed.

## Run without Laragon

    php -S localhost:8000

(needs MySQL running and the database imported). Open http://localhost:8000.

## Folders

| Folder | What is in it |
|---|---|
| `pages/` | One PHP file per page (see the list below), plus `api.php` (used by the heart / Follow / Schedule buttons) |
| `includes/` | Shared header and footer, settings (`config.php`), database (`db_config.php`, `db.php`), content loaded from the database (`data.php`), helpers (`functions.php`), login (`auth.php`) |
| `css/` | `style.css` |
| `js/` | `main.js` (hero slider, header search, like buttons, follow button) |
| `images/` | The pictures: `artists/`, `profiles/`, `home/`, `new/`, `showcase/`, `events/`. Their file names are stored in the `pictures` table |
| `database/` | `vela_artspace.sql` (import this in phpMyAdmin), plus `schema.sql`, `seed.sql` and `install.php` |

## Pages

| Page | File | Header underline |
|---|---|---|
| Home | `home.php` | Home |
| New (newly released artworks) | `new.php` | New |
| Users (everyone, with Admin tag) | `users.php` | Users |
| Artwork showcase | `showcase.php` | Artwork showcase |
| Artspace Events | `events.php` | Artspace Events |
| Artwork detail (one artwork) | `artwork-detail.php?id=N` | none |
| Showcase detail (one showcase, with comments) | `showcase-detail.php?id=N` | Artwork showcase |
| Public profile of a user | `profile.php?id=USER_ID` (`artists.php` and `artist-profile.php` redirect here) | none |
| Messages (private chats) | `messages.php` | none |
| Event schedule | `event-schedule.php?id=N` | none |
| Login / Sign up | `login.php`, `signup.php` | none |
| Search results | `search.php?q=...` | none |
| About Us / Contact Us / Privacy & Policy | `about.php`, `contact.php`, `privacy.php` | none |
| My profile (logged in only) | `user-profile.php` | none |
| Admin Overview (admins only) | `admin.php` | none |
| Log Out (button on My profile) | `logout.php` | none |

## Things you will want to change

- **Slide speed / scroller speed / logo file / footer picture / social links**: `includes/config.php`
- **Artworks, showcases, artists, events and their pictures**: edit the tables in phpMyAdmin. Save the picture file in `images/` and put its path (e.g. `images/new/new-1.png`) in the `pictures` table. A picture file may only be used once. Add the artist first, then the artwork with that artist's id.
- **Hero slide pictures** (still empty placeholders): `$heroSlides` at the top of `includes/data.php`.
- **Logo**: save it as `images/logo.png` and it replaces the dashed "LOGO" box automatically.
- **Footer background**: save the dark web texture as `images/footer-bg.jpg` and the footer uses it.
- **About / Contact / Privacy words**: edit `pages/about.php`, `pages/contact.php`, `pages/privacy.php`.
- **Header / footer**: `includes/header.php` and `includes/footer.php` - edit once, every page updates.

## How the pages connect

- Header: Logo and Home -> home, New, Artists, Artwork showcase, Artspace Events, Login.
- Search icon: click it and the search box opens. Enter searches, Esc or clicking elsewhere closes it.
- Footer: About Us, Contact Us, Privacy & Policy.
- Home scroller / New picture -> `artwork-detail.php?id=N`. Showcase picture -> `showcase-detail.php?id=N`.
- Artist row / Go to Profile -> `artist-profile.php?id=N`. Event Schedule button -> `event-schedule.php?id=N`.
- Login page "Sign up" -> sign up page. Sign up page "Login" -> login page.

## Profile: Edit profile, post artworks and events

- **Edit profile** opens a popup to change your profile picture, username and **display name**. The display name is also your artist name (it must be unique).
- **My events** tab -> **Post event** (picture, title, location, date, time, description). Events are reviewed by admins exactly like artworks.
- **My artworks** tab -> **Post artwork** (picture, title, medium, size, year, description). New artworks are `in_review` and only show on the New page after an admin approves them (admins publish straight away). Every posted artwork gets the poster as its artist (an artist profile is made on the first post).
- Uploaded pictures are saved in `images/uploads/`. The same picture (checked by file content, `pictures.file_hash`) can't be uploaded twice. Max 5 MB; if bigger files fail, raise `upload_max_filesize` / `post_max_size` in php.ini.
- Changes requested by an admin move an artwork to **Draft**; press **Send for review** to resubmit.

## Users, search and chat

- **Users** (`users.php`) lists everyone. Click a card for their public profile (picture, name, bio, followers, follow button, their published artworks and events).
- The search bar finds artworks, showcases, events **and users**; a user result opens their profile.
- Chats are private between two people (`conversations`, `chat_messages`, `chat_hidden` tables). Open them from **Messages** on your profile.
- **Contact Us** -> **Chat with an admin** lets you pick which admin to message.
- **Contact owner** (artwork page) and **Contact publisher** (event page) open a private chat with that person, with the artwork/event attached as "About:".
- Admins read the same chats in Admin Space -> Messages.

## Reports

- Logged-in users see a **Report** link on artworks, showcases, comments and public profiles (never on their own things). A pop-up asks for a reason (spam, inappropriate, harassment, copyright, fake account, other) and optional details (max 500 characters). Logged-out visitors are sent to the login page.
- Abuse protection (`includes/reports.php`, checked on the server): one report per person per item (UNIQUE key in `reports`), no reporting your own content or account, at most 5 reports per hour and 20 waiting at a time, and reporting is paused if admins dismissed 5 of your reports in the last 30 days. Change the numbers at the top of `includes/reports.php`.
- Reports are saved in the `reports` table with a snapshot of the title, so they stay readable after the content is removed.

## Admin Space (admins only: `admin.php`)

| Page | What it does |
|---|---|
| Overview (`admin.php`) | Totals (artworks, users, events, awaiting review), recent artworks with a red **Delete** (asks "Are you sure?"), gallery activity |
| All artworks (`admin-artworks.php`) | Every artwork, with Delete |
| Users (`admin-users.php`) | Username, Joined at, Status (Admin/User), Action (Delete). **Only `admin@vela.test`** can make someone an admin or a normal user, or delete another admin. Change that account in `includes/config.php` (`SUPER_ADMIN_EMAIL`) |
| Review Submissions (`admin-review.php`) | Artworks and Events tabs; Awaiting review / Published / Drafts, one submission at a time: **Approve & publish** or **Request changes** |
| All events (`admin-events.php`) | Every event, with search and Delete |
| Reports (`admin-reports.php`) | Filter by status (Needs review, Open, Reviewing, Resolved, Dismissed) and type, search. Per report: change status + note, **Remove** the artwork/showcase/comment, **Unpublish** an artwork, **Warn** the poster by private message, or **Delete** the account (same admin rules as the Users page). Removing or deleting closes every waiting report about it. The menu shows how many reports are waiting |
| Messages (`admin-messages.php`) | Inbox, reply, Ignore, Mark all as read |

All admin buttons post to `admin-action.php`, which checks who is allowed, so the rules can't be skipped by editing the page.

## Logged in / logged out

- Log in on `login.php` (or sign up on `signup.php`). `includes/auth.php` has `is_logged_in()`, `is_admin()` and `current_user()`, all read from the `users` table.
- Logged in, the **Login** button becomes a round button with your profile picture (your initials if you have none). It opens **My profile** (`user-profile.php`).
- My profile: tabs for **Saved artworks**, **Following** and **Scheduled events**. Normal users see **Log Out**; admins (`is_admin = 1`) also see **Admin Overview**.
- Not logged in, pressing a heart / Follow / Schedule button sends you to the login page.
- Showcase and artwork pages get a **Comment...** box for logged-in visitors.
- Home slider pictures are `images/hero/hero-1..3.jpg` (list in `includes/data.php`); the logo is `images/logo.png` (set in `includes/config.php`). Privacy & Policy text lives in `pages/privacy.php`; it describes what the code really does (cookies, uploads, chats, deletion), so update it whenever you add a feature that changes how data is handled (email sending, analytics, password reset, self-service account deletion) and change its "Last updated" date.
- Still to do: the "Forgot password?" link does nothing yet.


## V14 community/admin extensions

`database/upgrade_from_14.sql` adds the tables for admin activity logs, submission feedback history and artwork collections to an existing database that does not have them yet (see **Fresh install or upgrade?** above). It does not erase existing website data. A fresh install of `vela_artspace.sql` already includes these tables.

Notifications were removed (no menu link, page, preferences or alerts). If your database still has the old `notifications` and `notification_preferences` tables, `database/remove_notifications.sql` drops them (optional).
