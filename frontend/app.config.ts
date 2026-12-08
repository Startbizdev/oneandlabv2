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
      /* Boutons pilule du site public (police d'affichage), une seule couleur d'action : l'encre. */
      slots: {
        base: 'rounded-full font-display font-semibold justify-center disabled:opacity-40 aria-disabled:opacity-40',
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
        {
          color: 'primary',
          variant: 'solid',
          class: 'bg-ink text-white hover:bg-ink/90 hover:text-white active:bg-ink/90 disabled:bg-ink aria-disabled:bg-ink focus-visible:outline-ink dark:bg-white dark:text-ink dark:hover:bg-white/90',
        },
        { color: 'neutral', variant: 'outline', class: 'ring-line text-ink hover:bg-mist' },
        { color: 'neutral', variant: 'ghost', class: 'text-ink-soft hover:bg-mist hover:text-ink' },
        { color: 'neutral', variant: 'soft', class: 'bg-mist text-ink hover:bg-[#eaefed]' },
        // Variantes secondaires « primary » : même rendu encre que neutral (le turquoise reste réservé à la navigation active et à la marque).
        { color: 'primary', variant: 'outline', class: 'ring-line text-ink hover:bg-mist active:bg-mist disabled:bg-transparent dark:ring-gray-700 dark:text-white dark:hover:bg-gray-800' },
        { color: 'primary', variant: 'ghost', class: 'text-ink hover:bg-mist active:bg-mist dark:text-white dark:hover:bg-gray-800' },
        { color: 'primary', variant: 'link', class: 'text-primary-900 dark:text-primary-300' },
        { color: 'primary', variant: 'soft', class: 'bg-mist text-ink hover:bg-[#eaefed] active:bg-[#eaefed] dark:bg-gray-800 dark:text-white' },
        { color: 'primary', variant: 'subtle', class: 'bg-mist text-ink ring-line hover:bg-[#eaefed] dark:bg-gray-800 dark:text-white dark:ring-gray-700' },
      ],
      defaultVariants: {
        size: 'md',
        color: 'primary',
        variant: 'solid',
      },
    },
    /* Pastilles d'état : arrondies, police d'affichage ; la couleur est réservée à ce qui demande l'attention. */
    badge: {
      slots: { base: 'rounded-full font-display font-semibold' },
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
      slots: { root: 'rounded-[18px] overflow-hidden' },
      variants: {
        variant: {
          outline: { root: 'bg-default ring ring-default divide-y divide-default' },
        },
      },
    },
    /* Onglets « pilule » : rail gris clair, onglet actif blanc et texte encre (comme le site public). */
    tabs: {
      slots: { trigger: 'font-display font-semibold' },
      variants: {
        variant: {
          pill: { list: 'bg-mist rounded-full', indicator: 'rounded-full bg-white shadow-xs', trigger: 'rounded-full' },
          link: { list: 'border-line' },
        },
      },
      compoundVariants: [
        { color: 'primary', variant: 'pill', class: { indicator: 'bg-white', trigger: 'data-[state=active]:text-ink' } },
        { color: 'neutral', variant: 'pill', class: { indicator: 'bg-white', trigger: 'data-[state=active]:text-ink' } },
        { color: 'primary', variant: 'link', class: { indicator: 'bg-ink', trigger: 'data-[state=active]:text-ink' } },
      ],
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
