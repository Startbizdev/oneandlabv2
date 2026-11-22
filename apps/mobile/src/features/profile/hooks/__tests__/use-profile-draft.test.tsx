import { createElement, useState } from 'react';
import renderer, { act } from 'react-test-renderer';
import { useProfileDraft } from '../useProfileDraft';

type Server = { first_name: string; address: { label: string; lat: number; lng: number } | null };
type Draft = {
  firstName: string;
  address: { label: string; lat: number; lng: number; city?: string; postal_code?: string } | null;
};

const fromServer = (d: Server): Draft => ({ firstName: d.first_name, address: d.address });

type Handle = {
  draft: Draft;
  dirty: boolean;
  set: (next: Draft) => void;
  commit: () => void;
};

function mount(initial: Server) {
  const handle = {} as Handle;
  function Harness({ data }: { data: Server }) {
    const [draft, setDraft] = useState<Draft>({ firstName: '', address: null });
    const { dirty, commit } = useProfileDraft('user-1', data, draft, fromServer, setDraft);
    Object.assign(handle, { draft, dirty, set: setDraft, commit });
    return null;
  }
  let tree!: renderer.ReactTestRenderer;
  act(() => {
    tree = renderer.create(createElement(Harness, { data: initial }));
  });
  const serve = (data: Server) => act(() => tree.update(createElement(Harness, { data })));
  return { handle, serve };
}

const SAVED: Server = { first_name: 'Jean', address: { label: '1 rue A, Paris', lat: 48.8, lng: 2.3 } };

describe('useProfileDraft', () => {
  it('ne reste pas « modifié » après un enregistrement que le serveur renvoie normalisé', () => {
    const { handle, serve } = mount({ first_name: 'Jean', address: null });
    expect(handle.dirty).toBe(false);

    // Adresse choisie dans l'autocomplétion (city, postal_code) et prénom avec espace final.
    act(() =>
      handle.set({
        firstName: 'Jean ',
        address: { label: '1 rue A, Paris', lat: 48.8, lng: 2.3, city: 'Paris', postal_code: '75001' },
      }),
    );
    expect(handle.dirty).toBe(true);

    act(() => handle.commit());
    expect(handle.dirty).toBe(false);

    serve(SAVED);
    expect(handle.dirty).toBe(false);
    expect(handle.draft).toEqual(fromServer(SAVED));
  });

  it("reste propre si le serveur renvoie la même réponse (aucun changement côté serveur)", () => {
    const initial = { first_name: 'Jean', address: null };
    const { handle } = mount(initial);
    act(() => handle.set({ firstName: 'Jean ', address: null }));
    expect(handle.dirty).toBe(true);
    act(() => handle.commit());
    expect(handle.dirty).toBe(false);
  });

  it('garde une saisie faite après l’enregistrement', () => {
    const { handle, serve } = mount({ first_name: 'Jean', address: null });
    act(() => handle.set({ firstName: 'Jeanne', address: null }));
    act(() => handle.commit());
    act(() => handle.set({ firstName: 'Jeannette', address: null }));
    serve({ first_name: 'Jeanne', address: null });
    expect(handle.draft.firstName).toBe('Jeannette');
    expect(handle.dirty).toBe(true);
  });

  it('préserve les modifications en cours lors d’un rafraîchissement sans enregistrement', () => {
    const { handle, serve } = mount({ first_name: 'Jean', address: null });
    act(() => handle.set({ firstName: 'Paul', address: null }));
    serve({ first_name: 'Jean', address: SAVED.address });
    expect(handle.draft).toEqual({ firstName: 'Paul', address: SAVED.address });
    expect(handle.dirty).toBe(true);
  });
});
