[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0)

## AdminTools

It's a MODx Revolution Extra for administrators and developers. It adds some features:
- favorite elements to the elements tree (for each user individually);
- the log of the edited elements (add a button to the topbar of the elements tree);
- ability to remember the last system settings filter parameters - namespace and area (for each user individually);
- ability to switch off check the permissions for users while building the tree. It reduces building time from 0,43s to 0,03s and amount of used memory from 6.5Mb to 5.2Mb (on my test site);
- a system setting which disables clearing the site cache while saving the resource, MODX clears only the current resource cache; 
- a checkbox "Create cache" to the resource form which allows to save the resource to the cache when you save it.
- a system setting for hiding component description at "Extras" menu;
- backend users can log in via email or user name. Need to do some manipulations. 
- automatic log out the user if he is blocked or inactive.
- user notes. You can find it in the user menu next to other items (profile, messages, logout). Take a [look](http://modzone.ru/blog/2016/04/21/admintools-user-notes/).
- a tab "Resources" to the template form and a link to the template to the resource form.
- animation of the manager menu to prevent misclick.
- alternative permissions for resources (added "Permissions" tab to the resource form).
- plugin table with bound events.
- the tree sidebar can be placed either on the left or on the right side.
- 2 color themes with ability to customize them or add custom one.
- ability to load custom style and javascript files in the manager.
- permissions for package actions.
- disable setting the authenticated user from "mgr" context for a guest user on a website.
- ability to lock the admin panel without logging out by timeout or manually.
- unread messages indicator.

### Setting the email authentication in the backend
* Create a new document with blank template and call the snippet "adminTools" in it. For example
```
<!DOCTYPE html>
<html lang="[[++cultureKey]]">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=[[++modx_charset]]" />
    <meta name="robots" content="noindex" />
    <base href="[[++site_url]]" />
    <title>[[*pagetitle]]</title>
</head>    
<body>
    [[!adminLogin]]
</body>
</html>
```
* Write the id of this document to the system setting **admintools_loginform_resource**.
* Switch the system setting **admintools_email_authorization** to TRUE.  

Now you can log in to the manager via email if you have the corresponding permission.  

**IMPORTANT!**  
Only user with the same user-agent and ip can log in using the authentication link.

### Alternative permissions for resources
Use it to restrict access to the pages of the site following the rules: 
* Permissions for everyone have the lowest priority.
* Permissions for user groups have a higher priority. This permissions are applied from top to bottom of the group list. To change the order of application use the priority field. 
* User permissions have the highest priority.  

To close pages from guests add the permission on the resource page for the guests with 'deny' value.

### Color themes
By default available 2 themes - "dark" and "purple". But you can create your own. Copy the purple theme file - **assets/components/admintools/css/mgr/themes/purple.css** and give it the name of your theme. For example, green.css. Change the theme class '.purple-theme' on the '.green-theme' within. Tune it as needed. Set the system setting **admintools_theme** to "green".

### Custom style and javascript files
This feature is designed to add custom style and js files to the manager interface. You can customize the manager interface as you wish. Use the corresponding system settings - **admintools_custom_css** and **admintools_custom_js**. If you want to add multiple files, separate them by commas.  
For example, if you want to add nice scroll to the tree sidebar you need to add two js files - jquery and nicescroll. Download the [nicescroll](//code.google.com/archive/p/jquery-nicescroll/downloads) library and save it in the *assets/components/admintools/js/mgr/custom/* folder. Then open it and add to the end next code
```
Ext.onReady(
    function() {
        $("#modx-leftbar-tabpanel").parent('div').niceScroll({zindex:1000});
    }
);
```  
Now set the value `//ajax.googleapis.com/ajax/libs/jquery/2.1.0/jquery.min.js,{adminToolsJs}custom/jquery.nicescroll.js` to the **admintools_custom_js** system setting. Enjoy.  
![](https://file.modx.pro/files/b/2/b/b2bbc6344dabb41d546abf2486a066ae.png)
\* Use `{adminToolsJs}` instead of *assets/components/admintools/js/mgr/*, `{adminToolsCss}` instead of *assets/components/admintools/css/mgr/*.

### Package actions
This feature allows to prohibit certain actions with packages. To do it you need to specify the "admintools_package_actions" system setting according to the format:
```$javascript
// Javascript object format
{packageName1: {action1:false, action2:'Special message for the action2', action3:false, message:"Default message!"},
packageName2, {action1:"You can't do it!"}}
```
The package name is case sensitive.
For example, you can prevent the manager from deleting the "Ace" package.
```$javascript
{Ace: {remove:false, message:"You can't do it! This is a very important package."}}
// is equivalent to
{Ace: {remove:"You can't do it!"}}
```
Allow only viewing the details of the package.
```$javascript
{Ace: {details:true, all:"This action is prohibited."}}
```

**Available actions:**
- install
- reinstall
- uninstall
- update
- remove
- checkupdate
- details
- all
- message

### Lock the admin panel
![Lock admin panel](https://modzone.ru/assets/images/articles/223/admintools_lock_en2.jpg)
![Lock admin panel](https://modzone.ru/assets/images/articles/223/admintools_lock_en.jpg)

### MODX compatibility and downloads

Starting from **AdminTools 1.16.0-pl**, the package supports both MODX Revolution 2.8.x and MODX 3.2.x from a single codebase. Each release publishes two transport packages:

| MODX version | PHP | Install this package |
| --- | --- | --- |
| MODX Revolution **2.8.8-pl** (2.8.x) | 8.1, 8.2, 8.3 | `admintools-<version>-pl-modx2.transport.zip` |
| MODX Revolution **3.2.4-pl** (3.2.x) | 8.1, 8.2, 8.3 | `admintools-<version>-pl-modx3.transport.zip` |

Download packages from [GitHub Releases](https://github.com/sergant210/AdminTools/releases).

**How to choose the right package:**
- If your site runs MODX 2.8.x, install the `*-modx2.transport.zip` package.
- If your site runs MODX 3.2.x, install the `*-modx3.transport.zip` package.
- Do not install the MODX 2 package on MODX 3 or vice versa.

### Migration guide (MODX 2 -> MODX 3)

Before upgrading:
1. Create full backups (database + files). Pay special attention to custom AdminTools data (notes, favorites, permissions/settings).
2. Test the upgrade on a staging copy first.
3. Make sure you are on a supported target: MODX 2.8.8-pl / MODX 3.2.4-pl and PHP 8.1-8.3.

Upgrade order:
1. Upgrade MODX itself using the official MODX migration procedure.
2. Install AdminTools package that matches your MODX major version (`modx2` for MODX 2, `modx3` for MODX 3).
3. When upgrading AdminTools from 1.15.x, the package includes an update that migrates AdminTools tables to InnoDB where needed. Backups are required before this step.
4. Clear MODX cache and log in to Manager.

Known risk:
- There is a reported risk of AdminTools table/column data loss during the 1.15.x -> 1.16.x upgrade in some setups (see [#54](https://github.com/sergant210/AdminTools/issues/54)). Keep a DB backup and verify AdminTools notes/favorites/permissions data after upgrade.

After upgrade, verify:
- Manager login/logout works (including AdminTools login options if enabled).
- AdminTools system settings and permissions are preserved.
- AdminTools UI (notes, favorites, plugins/events, element log, permissions) opens without fatal errors.
- Package install/uninstall works in Package Manager.

Notes:
- MODX 3.2.x is the supported/tested MODX 3 target. Older MODX 3 alpha/beta builds may behave differently.
- AdminTools 1.16.0+ is tested in CI on MODX 3.2.4-pl with `load_deprecated_global_class_aliases = false`. If you use an older AdminTools version, upgrade AdminTools before disabling deprecated aliases.
- CI smoke verifies install/upgrade on MODX 2.8.8-pl and fresh install on MODX 3.2.4-pl (PHP 8.1-8.3).

### Supported / CI test matrix

| MODX | PHP 8.1 | PHP 8.2 | PHP 8.3 | Status |
| --- | --- | --- | --- | --- |
| 2.8.8-pl | CI smoke | CI smoke | CI smoke | Supported (install/upgrade smoke in CI) |
| 3.2.4-pl | CI smoke | CI smoke | CI smoke | Supported (install/upgrade smoke in CI, alias-off smoke enabled) |

Notes:
- CI builds transport packages, verifies package manifest, then runs install/upgrade smoke on MODX 2 and install smoke on MODX 3.
- Upgrade baseline (1.15.3-pl) is checked on MODX 2 cells; MODX 3 runs fresh install smoke.
- Compatibility strategy and release rules are documented in [ADR 0001](docs/adr/0001-modx3-compat-strategy.md). Historical migration tracking: [#34](https://github.com/sergant210/AdminTools/issues/34).
- Existing screenshots in README are from MODX 2 UI; AdminTools UI workflow is the same on MODX 3, but visual details may differ slightly.

#### Remark
All these features can be switched off by the corresponding system setting. Some features are disabled by default.

[Russian documentation](https://modzone.ru/documentation/admintools.html).
