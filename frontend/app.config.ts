export default defineAppConfig({
  toaster: {
    position: 'top-right' as const,
  },
  ui: {
    colors: {
      primary: 'primary',
      secondary: 'secondary',
      neutral: 'slate',
    },
    button: {
      slots: {
        base: 'rounded-xl font-medium justify-center',
        label: 'whitespace-normal text-center',
      },
      variants: {
        size: {
          xs: { base: 'min-h-9 min-w-9 px-2.5 py-1.5 text-xs gap-1.5' },
          sm: { base: 'min-h-11 min-w-11 px-3 py-2 text-sm gap-2' },
          md: { base: 'min-h-11 px-4 py-2.5 text-sm gap-2' },
          lg: { base: 'min-h-12 px-5 py-3 text-base gap-2' },
          xl: { base: 'min-h-12 px-6 py-3 text-base gap-2' },
        },
      },
      compoundVariants: [
        { color: 'primary', variant: 'solid', class: 'text-primary-950 hover:text-primary-950' },
        { color: 'primary', variant: 'outline', class: 'text-primary-900 dark:text-primary-300' },
        { color: 'primary', variant: 'ghost', class: 'text-primary-900 dark:text-primary-300' },
        { color: 'primary', variant: 'link', class: 'text-primary-900 dark:text-primary-300' },
        // Turquoise sur turquoise pâle illisible (bouton « Messages » de la fiche RDV patient) : texte foncé.
        { color: 'primary', variant: 'soft', class: 'text-primary-900 dark:text-primary-300' },
        { color: 'primary', variant: 'subtle', class: 'text-primary-900 dark:text-primary-300' },
      ],
      defaultVariants: {
        size: 'md',
        color: 'primary',
        variant: 'solid',
      },
    },
    badge: {
      defaultVariants: {
        size: 'md',
        variant: 'subtle',
        color: 'primary',
      },
    },
    /*
     * Champs de saisie : pleine largeur par défaut (Nuxt UI les met en inline-flex, donc à la largeur
     * du texte, ex. « Commentaire » étroit). Une classe de largeur passée au composant (w-40, sm:w-64…)
     * reste prioritaire : tailwind-merge garde la classe du composant.
     */
    input: {
      slots: { root: 'w-full', base: 'rounded-xl' },
      variants: { size: { md: { base: 'min-h-11 px-3 py-2.5 text-sm' } } },
      defaultVariants: {
        size: 'md',
      },
    },
    inputMenu: { slots: { root: 'w-full' } },
    inputNumber: { slots: { root: 'w-full' } },
    inputTags: { slots: { root: 'w-full' } },
    selectMenu: { slots: { base: 'w-full' } },
    select: {
      slots: { base: 'w-full rounded-xl' },
      variants: { size: { md: { base: 'min-h-11 px-3 py-2.5 text-sm' } } },
      defaultVariants: {
        size: 'md',
      },
    },
    textarea: {
      slots: { root: 'w-full', base: 'rounded-xl leading-relaxed' },
      defaultVariants: {
        size: 'md',
      },
    },
    /* Carte : un seul style Cary (contour fin neutre, arrondi 2xl, pas d'ombre). Ne pas le redéfinir par écran. */
    card: {
      slots: { root: 'rounded-2xl overflow-hidden' },
      variants: {
        variant: {
          outline: { root: 'bg-default ring ring-default divide-y divide-default' },
        },
      },
    },
    formField: {
      /*
       * Indication (hint) à droite du libellé : un texte long passe à la ligne sous le libellé
       * au lieu d'écraser le libellé dans une colonne étroite.
       */
      slots: {
        labelWrapper: 'flex flex-wrap content-center items-baseline justify-between gap-x-3 gap-y-0.5',
        hint: 'text-muted text-xs',
      },
      defaultVariants: {
        size: 'md',
      },
    },
  },
})
