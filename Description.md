## Visual layouts for your editors. Clean code for your developers.

Give your clients the freedom to create flexible page layouts without writing CSS or asking a developer for every change.

**Easy Layout** brings an intuitive drag-and-resize grid to the Craft CMS control panel. Instead of working with a vertical list of nested entries and manually configured column widths, editors can arrange their content visually, exactly where they want it.

You build the components. Your clients decide how to arrange them.

And because Easy Layout stores positioning data independently of your content fields and front-end framework, you stay in control of how everything is rendered.

### Features

* **Drag, resize, arrange.** Give editors a visual grid where they can position and resize nested entries directly. Changes are saved automatically, without manually configuring column widths or offsets.
* **Built for nested content.** Easy Layout supports grids within grids, including nested entries opened in Craft's slideouts. Even complex content structures remain easy to manage.
* **Flexible grid configuration.** Configure the number of columns, minimum block width, and default width for new blocks individually for each field.
* **Works with Craft, not against it.** Rearranging blocks on the grid also updates Craft's native nested-entry order. Your existing queries using `sortOrder` continue to work as expected.
* **Framework-independent layout data.** Layout positions and widths are stored separately from your content model and front-end framework. Bootstrap is supported today, with an architecture designed to accommodate additional frameworks in the future.
* **Bootstrap-ready templates.** Use `craft.easyLayout.getBootstrapClasses(entryId)` to generate Bootstrap column and offset classes automatically. Easy Layout handles the conversion from your configured grid to Bootstrap's 12-column system.
* **Keep your content model clean.** Layout information lives in its own database table, so there's no need to add separate positioning fields to your entry types.
* **No custom editor UI required.** Drag-and-resize functionality, layout persistence, and template helpers are built in. You focus on building the website, not maintaining another layout editor.

### How it works

1. **Configure your grid.** Add an Easy Layout Grid field to an entry type, choose which nested entry types it accepts, and configure the grid dimensions.
2. **Let editors take control.** Editors add their content blocks as usual, then drag and resize them directly in the Craft CMS control panel. Easy Layout saves their positions and widths automatically.
3. **Render it your way.** Use the provided Twig helpers to translate the saved layout into your front-end markup. With Bootstrap, `craft.easyLayout.getBootstrapClasses(entryId)` generates the appropriate column and offset classes.

### More flexibility for editors. Less maintenance for developers.

Easy Layout gives your clients the creative freedom they expect from a modern page builder, while keeping the structured content and developer control that make Craft CMS so powerful.
