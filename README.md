# Easy Layout

Easy Layout is a Craft CMS plugin. It lets editors drag and resize nested entries on a visual grid. It needs no CSS work from you.

You build the nested entry types. Easy Layout stores the width and position of each entry. You render that layout in your own Twig templates.

## Requirements

This plugin needs Craft CMS 5.0.0 or later. It needs PHP 8.2 or later. Use of Bootstrap V3 or higher is recommended.

## Installation

Install this plugin from the Plugin Store, or install it with Composer.

#### From the Plugin Store

1. Open the Plugin Store in your project's control panel.
2. Search for "Easy Layout".
3. Press "Install".

#### With Composer

Open a terminal and run these commands:

```bash
# go to the project directory
cd /path/to/my-project.test

# tell Composer to load the plugin
composer require digitale-jungle/craft-easy-layout

# tell Craft to install the plugin
./craft plugin/install easy-layout
```

## Field setup

Add an "Easy Layout Grid" field to an entry type. The field settings are:

| Setting | What it does |
|---|---|
| Entry Types | The nested entry types editors can place in the grid. |
| Min Entries | The minimum number of entries the field allows. |
| Max Entries | The maximum number of entries the field allows. |
| Grid size | The total number of columns in the grid. Use `12` for a standard Bootstrap grid. |
| Minimal width | The minimum width, in columns, for any block. |
| Default width | The width, in columns, that a new block gets before an editor resizes it. |

Editors drag and resize entries directly on this field in the control panel. Easy Layout saves each entry's width, column (`x`), and row (`y`) on its own. You do not add these as fields on the entry type.

## Templating

Easy Layout stores only the raw layout data: a width, an `x` column, and a `y` row for each nested entry. It does not render HTML for you. Use the functions below in your own templates to turn that data into CSS classes.

All functions are methods on the `craft.easyLayout` Twig variable. All functions take the nested entry's `id`.

### Function overview

| Function | Returns | Use it to |
|---|---|---|
| `getBootstrapClasses(entryId, breakpoint = 'md')` | string | Get an entry's Bootstrap col/offset classes. |
| `getBootstrapNewLine(entryId)` | boolean | Find out if an entry starts a new grid row. |
| `getX(entryId)` | integer or `null` | Get an entry's raw column number. |
| `getY(entryId)` | integer or `null` | Get an entry's raw row number. |

### craft.easyLayout.getBootstrapClasses(entryId, breakpoint)

Use this function to get Bootstrap column and offset classes for one nested entry.

- `entryId` (integer, required) — the ID of the nested entry.
- `breakpoint` (string, optional) — the Bootstrap breakpoint to use in the class names. Defaults to `'md'`.

This function returns a string, for example `"col-md-6 offset-md-2"`.

This function reads the field's own `gridSize` setting on its own. You do not pass `gridSize` in.

The offset class only appears when the entry has a real gap before it. It does not appear just because the entry's `x` is greater than zero.

```twig
{% for entry in entity.myGridField.all() %}
  <div class="{{ craft.easyLayout.getBootstrapClasses(entry.id) }}">
    {{ entry.title }}
  </div>
{% endfor %}
```

To use a different breakpoint, pass it as the second argument:

```twig
<div class="{{ craft.easyLayout.getBootstrapClasses(entry.id, 'lg') }}">
```

### craft.easyLayout.getBootstrapNewLine(entryId)

Use this function to find out if a nested entry starts a new grid row.

- `entryId` (integer, required) — the ID of the nested entry.

This function returns `true` or `false`. It compares the entry's row (`y`) with the row of the entry right before it.

Bootstrap's grid does not wrap a row on its own when column widths do not add up to 12. Use this function to add a line break, or close and open a new `.row` div, at the start of each new grid row.

```twig
<div class="row">
  {% for entry in entity.myGridField.all() %}
    {% if craft.easyLayout.getBootstrapNewLine(entry.id) %}
      </div><div class="row">
    {% endif %}
    <div class="{{ craft.easyLayout.getBootstrapClasses(entry.id) }}">
      {{ entry.title }}
    </div>
  {% endfor %}
</div>
```

### craft.easyLayout.getX(entryId)

Use this function to get the raw column number of a nested entry.

- `entryId` (integer, required) — the ID of the nested entry.

This function returns an integer, or `null` when the entry has no stored column yet.

Use `getBootstrapClasses()` for the common case of rendering an entry's width and offset. Use `getX()` only when you need the raw column number itself.

```twig
{% set column = craft.easyLayout.getX(entry.id) %}
<div data-col="{{ column }}">
  {{ entry.title }}
</div>
```

### craft.easyLayout.getY(entryId)

Use this function to get the raw row number of a nested entry.

- `entryId` (integer, required) — the ID of the nested entry.

This function returns an integer, or `null` when the entry has no stored row yet.

Use `getBootstrapNewLine()` for the common case of breaking rows in a template. Use `getY()` only when you need the raw row number itself, for example to group entries by row before you loop over them.

```twig
{% set row = craft.easyLayout.getY(entry.id) %}
<div data-row="{{ row }}">
  {{ entry.title }}
</div>
```

### Full example

This example renders a full Bootstrap grid for an Easy Layout Grid field named `myGridField`:

```twig
<div class="container">
  <div class="row">
    {% for entry in entity.myGridField.all() %}
      {% if not loop.first and craft.easyLayout.getBootstrapNewLine(entry.id) %}
        </div><div class="row">
      {% endif %}

      <div class="{{ craft.easyLayout.getBootstrapClasses(entry.id) }}">
        {% include '_components/' ~ entry.type.handle with { entry: entry } %}
      </div>
    {% endfor %}
  </div>
</div>
```

## Support

- Issues: https://github.com/DigitaleJungle/craft-easy-layout/issues
- Source: https://github.com/DigitaleJungle/craft-easy-layout
