import { useCallback } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Camera, ImageIcon, Trash2, type LucideIcon } from 'lucide-react-native';
import { showActionSheet } from '@/components/ui/ActionSheet';
import { handleApiError } from '@/lib/errors/handle-api-error';
import { useToast } from '@/providers/ToastProvider';
import { deletePatientRelativePhoto, uploadPatientRelativePhoto } from '../api/patient-relatives.service';
import { pickRelativePhoto, relativePhotoErrorMessage, type RelativePhotoSource } from '../lib/pick-relative-photo';
import { clearRelativePhotoCache, loadRelativePhotoLocalUri } from '../lib/relative-photo-cache';

/** URI locale de la photo d'un proche (téléchargée avec authentification), undefined sans photo ou en échec. */
export function useRelativePhotoUri(photoApiPath: string | null | undefined): string | undefined {
  const q = useQuery({
    queryKey: ['patient-relative-photo', photoApiPath],
    queryFn: () => loadRelativePhotoLocalUri(photoApiPath ?? ''),
    enabled: Boolean(photoApiPath),
    staleTime: Infinity,
  });
  return photoApiPath ? (q.data ?? undefined) : undefined;
}

type SheetAction = { label: string; icon: LucideIcon; run: () => void };

/** Ajout, remplacement et retrait de la photo d'un proche (feuille d'actions, permissions, envoi, cache). */
export function useRelativePhotoActions(relativeId: string | undefined, hasPhoto: boolean) {
  const qc = useQueryClient();
  const { show: toast } = useToast();

  const refresh = useCallback(async () => {
    if (relativeId) await clearRelativePhotoCache(relativeId);
    void qc.invalidateQueries({ queryKey: ['patient-relatives'] });
    void qc.removeQueries({ queryKey: ['patient-relative-photo'] });
  }, [qc, relativeId]);

  const uploadMut = useMutation({
    mutationFn: async (source: RelativePhotoSource) => {
      let photo;
      try {
        photo = await pickRelativePhoto(source);
      } catch (e) {
        throw new Error(relativePhotoErrorMessage(e));
      }
      if (!photo) return false;
      await uploadPatientRelativePhoto(relativeId!, photo);
      return true;
    },
    onSuccess: async (saved) => {
      if (!saved) return;
      await refresh();
      toast('Photo enregistrée', { type: 'success' });
    },
    onError: (e) => handleApiError(e, toast, 'uploadRelativePhoto'),
  });

  const deleteMut = useMutation({
    mutationFn: () => deletePatientRelativePhoto(relativeId!),
    onSuccess: async () => {
      await refresh();
      toast('Photo supprimée', { type: 'success' });
    },
    onError: (e) => handleApiError(e, toast, 'deleteRelativePhoto'),
  });

  const busy = uploadMut.isPending || deleteMut.isPending;

  const openPhotoActions = useCallback(async () => {
    if (!relativeId || busy) return;
    const actions: SheetAction[] = [
      { label: 'Prendre une photo', icon: Camera, run: () => uploadMut.mutate('camera') },
      { label: 'Choisir dans la galerie', icon: ImageIcon, run: () => uploadMut.mutate('library') },
    ];
    if (hasPhoto) {
      actions.push({
        label: 'Supprimer la photo',
        icon: Trash2,
        // Confirmation : la suppression est définitive (l'avatar dessiné revient).
        run: () =>
          void showActionSheet('Supprimer la photo ?', [{ label: 'Supprimer la photo', icon: Trash2 }]).then(
            (choice) => {
              if (choice === 0) deleteMut.mutate();
            },
          ),
      });
    }
    const index = await showActionSheet(hasPhoto ? 'Photo du proche' : 'Ajouter une photo', actions);
    if (index !== null) actions[index]?.run();
  }, [busy, deleteMut, hasPhoto, relativeId, uploadMut]);

  return { openPhotoActions, busy };
}
