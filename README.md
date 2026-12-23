# Frost

![The Frost home page on a computer in light mode and on a phone in dark mode](screenshots/00-cover.png)

A clean, calm, mobile friendly theme for [Question2Answer](https://www.question2answer.org/), inspired by its built-in Snow theme.

- A header with soft hills, and menu tabs with icons
- Uncrowded question lists: green always means solved
- Recent, Popular and Unanswered filters on the home page
- Useful side boxes: totals, questions that need help, categories, tags and top users
- Six theme colours, or your own
- Light and dark mode; visitors can switch for themselves
- Its own layout for phones, with "Ask" always in reach
- Copy buttons on code blocks, links to single answers, and answers you can sort
- Supports right-to-left languages

## Screenshots

Click any picture to see it full size.

### Home page

Solid green is solved, a green outline is answered, and orange still needs an answer.

<a href="screenshots/01-home.png"><img src="screenshots/01-home.png" alt="The home page in light mode" width="100%"></a>

### Questions and answers

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/03-question.png"><img src="screenshots/03-question.png" alt="A question with facts and related questions beside it" width="100%"></a><br><sub>A question</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/04-best-answer.png"><img src="screenshots/04-best-answer.png" alt="A best answer on a green background with comments under it" width="100%"></a><br><sub>The best answer, with a copy button on code</sub></td>
</tr>
</table>

### Light and dark

Follows each visitor's device, and they can switch for themselves.

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/02-home-dark.png"><img src="screenshots/02-home-dark.png" alt="The home page in dark mode" width="100%"></a><br><sub>Home page</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/05-question-dark.png"><img src="screenshots/05-question-dark.png" alt="A question in dark mode" width="100%"></a><br><sub>Question page</sub></td>
</tr>
</table>

### Find it or ask it

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/14-unanswered.png"><img src="screenshots/14-unanswered.png" alt="The home page showing only questions without answers" width="100%"></a><br><sub>One click shows what still needs an answer</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/06-ask.png"><img src="screenshots/06-ask.png" alt="The page for asking a question, with tips beside it" width="100%"></a><br><sub>Asking a question</sub></td>
</tr>
</table>

### Categories and people

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/15-categories.png"><img src="screenshots/15-categories.png" alt="All categories" width="100%"></a><br><sub>Categories</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/07-profile.png"><img src="screenshots/07-profile.png" alt="A member profile with points and answers" width="100%"></a><br><sub>A member profile</sub></td>
</tr>
</table>

### On phones

<table>
<tr>
<td width="25%" valign="top" align="center"><a href="screenshots/09-phone-home.png"><img src="screenshots/09-phone-home.png" alt="The home page on a phone" width="100%"></a><br><sub>Home</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/10-phone-answer.png"><img src="screenshots/10-phone-answer.png" alt="A best answer on a phone" width="100%"></a><br><sub>Best answer</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/11-phone-menu.png"><img src="screenshots/11-phone-menu.png" alt="The menu open on a phone" width="100%"></a><br><sub>Menu</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/12-phone-dark.png"><img src="screenshots/12-phone-dark.png" alt="The home page on a phone in dark mode" width="100%"></a><br><sub>Dark mode</sub></td>
</tr>
</table>

### Pick your colour

Teal, Green, Plum and Copper are shown here. Snow blue and Slate are also included, or you can use your own.

<a href="screenshots/13-colours.png"><img src="screenshots/13-colours.png" alt="The home page in teal, green, plum and copper" width="100%"></a>

### Easy settings

The optional plugin adds a settings page, so there are no files to edit.

<a href="screenshots/08-settings.png"><img src="screenshots/08-settings.png" alt="The settings page with colours, font and side boxes" width="100%"></a>

## What is included

| Folder | Needed? | What it is |
|---|---|---|
| `qa-theme/frost` | Yes | The theme |
| `qa-plugin/frost-settings` | Optional | A settings page for the colour, light or dark, font, hills, tab icons and side boxes |

Without the plugin, the theme uses its standard look: blue, Inter, and everything switched on.

## Requirements

- Question2Answer 1.8 or later (tested with 1.8.8)
- PHP 7.0 or later (tested with 7.0, 7.4, 8.0, 8.2 and 8.4)
- An up-to-date browser

## Install

1. Back up your site.
2. On this page, click **Code**, then **Download ZIP**, and unzip the file on your computer.
3. Copy these two folders into your Question2Answer site:

   | Copy this folder | Into your site's |
   |---|---|
   | `qa-theme/frost` | `qa-theme` folder |
   | `qa-plugin/frost-settings` (optional) | `qa-plugin` folder |

   Copy only these two. Don't replace your site's whole `qa-theme` or `qa-plugin` folder, because your other themes and plugins are in there.
4. Turn the theme on:
   - **With the plugin:** go to **Admin > Plugins**, open the options for "Frost settings" and click **Use Frost on computers and phones**.
   - **Without the plugin:** go to **Admin > General** and choose Frost for both **Site theme** and **Theme for mobiles**.

If an "Enabled" box is shown beside the plugin and is not ticked, tick it and save first.

## Settings

Go to **Admin > Plugins > Frost settings > options** to change:

- the main colour (a colour that is too light to read is darkened for you)
- light, dark, or the visitor's own device setting
- the font
- the line under the site name on the home page
- the hills in the header and the icons on the menu tabs
- each side box: welcome, "Can you help?", categories, popular tags, top users and related questions

To show a logo picture instead of the site name, go to **Admin > Layout** and tick **Show a logo image in the page header**.

## Clean web addresses

Addresses without `index.php` are a Question2Answer setting: rename `.htaccess-example` to `.htaccess`, then choose the first **URL structure** in **Admin > General**.

On newer versions of Apache, that option may not show "OK", and profile pages for names with a space may say "Forbidden". This happens with any theme. To fix it, change the end of the last `RewriteRule` line in `.htaccess` from `[L]` to `[BCTLS,L]`. If the site then shows a server error, your Apache is too old for this change, so put `[L]` back.

## Font and privacy

Inter is loaded from Google Fonts, so visitors' browsers contact Google. To avoid that, either:

- choose "The visitor's system font" in the settings, or
- put `inter-400.woff2`, `inter-500.woff2`, `inter-600.woff2` and `inter-700.woff2` in `qa-theme/frost/fonts`. The theme then uses those files instead.

## Translate

The theme has a few words of its own. Copy `lang/frost-lang-default.php` to `lang/frost-lang-xx.php`, where `xx` is your site's language code (for example `de`), and change the text on the right of each line. Keep every `^` sign. The settings page is in English only.

## Update

Download the ZIP again and copy the same two folders over the old ones. Your settings are kept in the database. Keep a copy of any files you changed yourself.

## Remove

Choose another theme for both **Site theme** and **Theme for mobiles** in **Admin > General**, then delete the two folders.

## Author

[ProThoughts](https://github.com/prothoughts)

The look is inspired by Snow, the theme by Q2A Market that comes with Question2Answer.

## Licence

GNU General Public License, version 2 or (at your option) any later version. See the [LICENSE](LICENSE) file.
