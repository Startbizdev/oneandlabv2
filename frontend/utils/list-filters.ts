/** Filtres de liste communs (ListFilterBar) : une liste déroulante par filtre, ou une période « Du / Au ». */
export type ListFilterOption = { label: string; value: string };

export type ListFilterField =
  | { type?: 'select'; key: string; label: string; options: ListFilterOption[]; default?: string; description?: string; hidden?: boolean }
  | { type: 'dateRange'; key: string; label: string; from: string; to: string; hidden?: boolean };
