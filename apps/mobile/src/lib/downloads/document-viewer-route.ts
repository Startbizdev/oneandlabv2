import { router } from 'expo-router';
import type { DocumentPreviewKind } from './document-file-kind';

/** Route racine de la visionneuse (`app/document.tsx`), accessible depuis n'importe quel rôle ou sheet. */
export const DOCUMENT_VIEWER_SEGMENT = 'document';

export type DocumentViewerParams = {
  uri: string;
  name?: string;
  kind: DocumentPreviewKind;
};

/** Ouvre un fichier local (PDF ou image) dans la visionneuse plein écran de l'app. */
export function openDocumentViewer(params: DocumentViewerParams): void {
  router.push({
    pathname: '/document',
    params: { uri: params.uri, name: params.name ?? '', kind: params.kind },
  });
}
