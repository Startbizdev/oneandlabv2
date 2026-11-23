import { useCallback, useEffect, useRef, useState } from 'react';
import { FullscreenImageViewer } from '@/components/ui/FullscreenImageViewer';
import { exportLocalFile, openLocalFile } from '@/lib/downloads/open-local-file';
import { detectLocalFileKind, type DocumentPreviewKind } from '@/lib/downloads/document-file-kind';
import { inspectMedDocFile, logMedDoc } from '@/lib/uploads/medical-doc-file-debug';
import { useToast } from '@/providers/ToastProvider';

interface Props {
  visible: boolean;
  localUri: string | null;
  fileName?: string;
  onClose: () => void;
}

/**
 * Aperçu d'un document : image en plein écran sur place ; PDF (ou format inconnu) via `openLocalFile`,
 * qui ouvre la visionneuse de l'app sur iOS et le lecteur du système sur Android. `onClose` est appelé
 * une fois le PDF confié à la visionneuse.
 */
export function MedicalDocumentPreviewModal({ visible, localUri, fileName, onClose }: Props) {
  const { show: toast } = useToast();
  const [exportBusy, setExportBusy] = useState(false);
  const [kind, setKind] = useState<{
    uri: string;
    value: DocumentPreviewKind | null;
  } | null>(null);
  const openedRef = useRef<string | null>(null);

  useEffect(() => {
    if (!visible || !localUri) {
      setKind(null);
      openedRef.current = null;
      return;
    }
    let cancelled = false;
    void detectLocalFileKind(localUri, fileName).then((value) => {
      if (cancelled) return;
      logMedDoc('preview:OPEN', { localUri, fileName, kind: value });
      void inspectMedDocFile(localUri, 'preview:modal');
      setKind({ uri: localUri, value });
    });
    return () => {
      cancelled = true;
    };
  }, [visible, localUri, fileName]);

  const resolved = kind && kind.uri === localUri ? kind.value : undefined;

  useEffect(() => {
    if (!visible || !localUri || resolved === undefined || resolved === 'image') return;
    if (openedRef.current === localUri) return;
    openedRef.current = localUri;
    void openLocalFile(localUri, fileName).then((res) => {
      if (!res.ok)
        toast(res.error ?? 'Ouverture du document impossible', {
          type: 'error',
        });
      onClose();
    });
  }, [visible, localUri, fileName, resolved, toast, onClose]);

  const handleExport = useCallback(async () => {
    if (!localUri || exportBusy) return;
    setExportBusy(true);
    const res = await exportLocalFile(localUri, fileName);
    setExportBusy(false);
    if (!res.ok) {
      toast(res.error ?? 'Enregistrement impossible', { type: 'error' });
    }
  }, [exportBusy, fileName, localUri, toast]);

  if (!visible || !localUri || resolved !== 'image') return null;

  return (
    <FullscreenImageViewer
      visible={visible}
      uri={localUri}
      onClose={onClose}
      onExport={() => void handleExport()}
      exportBusy={exportBusy}
    />
  );
}
