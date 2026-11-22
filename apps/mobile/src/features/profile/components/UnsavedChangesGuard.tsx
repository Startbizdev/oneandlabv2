import { useCallback, useState } from 'react';
import { usePreventRemove, useNavigation, type NavigationAction } from '@react-navigation/native';
import { ConfirmSheet } from '@/components/ui/ConfirmSheet';
import { useAfterSheetDismiss } from '@/components/ui/sheet/use-after-sheet-dismiss';

interface Props {
  /** Modifications locales non enregistrées. */
  dirty: boolean;
}

/**
 * Demande confirmation avant de quitter un formulaire modifié (retour, geste, bouton système).
 * L'action de retour n'est rejouée qu'une fois la sheet retirée : la confirmation est une route racine
 * (`app/sheet/[id].tsx`), et un `GO_BACK` rejoué pendant qu'elle est encore au sommet retirerait la sheet
 * au lieu de l'écran, laissant l'utilisateur bloqué sur le formulaire.
 */
export function UnsavedChangesGuard({ dirty }: Props) {
  const navigation = useNavigation();
  const [pendingAction, setPendingAction] = useState<NavigationAction | null>(null);
  const close = useCallback(() => setPendingAction(null), []);
  const { closeThen, onDismissed } = useAfterSheetDismiss(close);

  usePreventRemove(dirty, ({ data }) => setPendingAction(data.action));

  return (
    <ConfirmSheet
      visible={pendingAction !== null}
      title="Quitter sans enregistrer ?"
      message="Vos modifications seront perdues."
      confirmLabel="Quitter sans enregistrer"
      cancelLabel="Continuer la modification"
      onConfirm={() => {
        const action = pendingAction;
        if (action) closeThen(() => navigation.dispatch(action));
        else close();
      }}
      onClose={close}
      onDismissed={onDismissed}
    />
  );
}
