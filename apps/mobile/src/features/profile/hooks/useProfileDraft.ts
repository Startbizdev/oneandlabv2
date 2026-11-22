import { useCallback, useEffect, useRef, useState } from 'react';
import { ProfileDraft, isDraftDirty } from '@/features/profile/utils/profile-draft';

/**
 * Synchronise le brouillon avec la réponse serveur et indique s'il reste des modifications non enregistrées.
 * `ignoreForDirty` : champs enregistrés immédiatement (photos) qui ne doivent pas bloquer la sortie.
 *
 * `commit()` : à appeler au début du `onSuccess` de l'enregistrement. Le brouillon enregistré devient la
 * référence : l'écran n'est plus « modifié » (on peut le quitter sans confirmation) et la réponse serveur
 * suivante remplace les champs, même normalisés (espaces, adresse, liens), au lieu d'être prise pour une saisie.
 */
export function useProfileDraft<T extends object, Source>(
  subject: string | undefined,
  data: Source | undefined,
  current: T,
  fromServer: (data: Source) => T,
  apply: (draft: T) => void,
  ignoreForDirty: readonly (keyof T)[] = [],
): { dirty: boolean; commit: () => void } {
  const draft = useRef(new ProfileDraft<T>());
  const lastResponse = useRef<{ subject: string; data: Source } | null>(null);
  const latest = useRef({ subject, data, current, fromServer, apply });
  latest.current = { subject, data, current, fromServer, apply };
  const [syncedData, setSyncedData] = useState<Source | undefined>(undefined);
  /** Valeurs enregistrées, comparées au brouillon tant que la réponse serveur `data` n'a pas changé. */
  const [committed, setCommitted] = useState<{ data: Source | undefined; values: T } | null>(null);

  useEffect(() => {
    if (!subject || !data) return;
    if (lastResponse.current?.subject === subject && lastResponse.current.data === data) return;
    const state = latest.current;
    state.apply(draft.current.merge(subject, state.fromServer(data), state.current));
    lastResponse.current = { subject, data };
    setSyncedData(data);
    setCommitted(null);
  }, [subject, data]);

  const commit = useCallback(() => {
    const state = latest.current;
    if (!state.subject) return;
    draft.current.commit(state.subject, state.current);
    setCommitted({ data: state.data, values: state.current });
  }, []);

  let dirty = false;
  if (data !== undefined && syncedData === data) {
    const reference = committed && committed.data === data ? committed.values : fromServer(data);
    dirty = isDraftDirty(current, reference, ignoreForDirty);
  }
  return { dirty, commit };
}
