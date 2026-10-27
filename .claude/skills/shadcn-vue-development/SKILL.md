---
name: shadcn-vue-development
description: "Build all UI/UX in this app with shadcn-vue components. Activate whenever creating or modifying any Vue interface — pages, forms, dialogs, dropdowns, tabs, tables, buttons, inputs, badges, cards, navigation, sidebars — or when the user mentions a UI element, styling a control, a component, or 'add a component'. Enforces reusing/installing shadcn-vue primitives instead of hand-rolling raw HTML + Tailwind controls."
license: MIT
metadata:
  author: corepath
---

# shadcn-vue Development

This project's UI is built on **shadcn-vue** (see `components.json`, style `new-york-v4`).
Every UI/UX component MUST come from shadcn-vue. Do not hand-roll buttons, inputs,
selects, dialogs, tabs, tooltips, etc. as raw `<button>`/`<input>` + Tailwind when a
shadcn-vue primitive exists.

## When to Apply

Activate when:

- Creating or modifying any Vue page or component that renders UI
- Adding a control: button, input, select, checkbox, dialog/modal, dropdown, tabs,
  tooltip, badge, card, table, sheet, sidebar, breadcrumb, avatar, alert, skeleton, toast
- Reviewing/refactoring a page that uses hand-rolled markup for the above
- The user says "use shadcn", "component", "make it a modal", "add tabs", etc.

## Core Rules

1. **Reuse first.** Components live in `resources/js/components/ui/<name>/`. Import from
   `@/components/ui/<name>`. Check that directory before building anything.
2. **Install what's missing** via the CLI — never copy source by hand:
   `npx shadcn-vue@latest add <name>`
   (the project is already configured; files land in `components/ui/<name>/`).
3. **Compose, don't restyle.** Build features by composing primitives (e.g. `Dialog` +
   `Button` + `Input`), not by applying utility classes to native elements.
4. **Keep generated components stock.** Wrap/compose rather than editing files under
   `components/ui/` unless a customization is intentional and noted.
5. **One root element per component** (Inertia + Vue rule).

## Currently Installed

alert, avatar, badge, breadcrumb, button, card, checkbox, collapsible, dialog,
dropdown-menu, input, input-otp, label, navigation-menu, select, separator, sheet,
sidebar, skeleton, sonner (toast), spinner, stepper, tooltip.

Anything not in this list must be added with the CLI before use (e.g. `tabs`, `table`,
`popover`, `calendar`).

## Conventions

- **Styling tokens:** use the shadcn/Tailwind tokens already in the codebase
  (`bg-card`, `text-muted-foreground`, `border`, `bg-accent`, `text-foreground`, etc.)
  rather than raw colors. Pair with the `tailwindcss-development` skill.
- **Icons:** `lucide-vue-next`.
- **Forms:** shadcn `Input`/`Label`/`Select`/`Checkbox` bound to Inertia `useForm`,
  with `InputError` for messages (see `Employee201Form.vue`, `RepeatingSection.vue`).

## Example — the page needs tabs

Tabs is not installed. Do **not** hand-roll `<button v-for>` + `v-show`:

```bash
npx shadcn-vue@latest add tabs
```

```vue
<Tabs v-model="active">
  <TabsList>
    <TabsTrigger value="overview">Overview</TabsTrigger>
    <TabsTrigger value="details">Details</TabsTrigger>
  </TabsList>
  <TabsContent value="overview">…</TabsContent>
  <TabsContent value="details">…</TabsContent>
</Tabs>
```
