import { createElement } from 'react';
import renderer, { act } from 'react-test-renderer';
import { UnsavedChangesGuard } from '../UnsavedChangesGuard';

type SheetProps = {
  visible: boolean;
  onConfirm: () => void;
  onClose: () => void;
  onDismissed?: () => void;
};

const mockDispatch = jest.fn();
let mockPreventCallback: ((options: { data: { action: { type: string } } }) => void) | null = null;
let mockSheet: SheetProps | null = null;

jest.mock('@react-navigation/native', () => ({
  useNavigation: () => ({ dispatch: mockDispatch }),
  usePreventRemove: (_prevent: boolean, cb: typeof mockPreventCallback) => {
    mockPreventCallback = cb;
  },
}));

jest.mock('@/components/ui/ConfirmSheet', () => ({
  ConfirmSheet: (props: SheetProps) => {
    mockSheet = props;
    return null;
  },
}));

describe('UnsavedChangesGuard', () => {
  beforeEach(() => {
    mockDispatch.mockClear();
    mockSheet = null;
  });

  it('rejoue le retour seulement une fois la sheet de confirmation retirée', () => {
    act(() => {
      renderer.create(createElement(UnsavedChangesGuard, { dirty: true }));
    });
    const action = { type: 'GO_BACK' };
    act(() => mockPreventCallback?.({ data: { action } }));
    expect(mockSheet?.visible).toBe(true);

    act(() => mockSheet?.onConfirm());
    expect(mockSheet?.visible).toBe(false);
    // La sheet est encore au sommet de la pile racine : un GO_BACK maintenant la retirerait à la place de l'écran.
    expect(mockDispatch).not.toHaveBeenCalled();

    act(() => mockSheet?.onDismissed?.());
    expect(mockDispatch).toHaveBeenCalledWith(action);
  });

  it('ne navigue pas si l’utilisateur continue la modification', () => {
    act(() => {
      renderer.create(createElement(UnsavedChangesGuard, { dirty: true }));
    });
    act(() => mockPreventCallback?.({ data: { action: { type: 'GO_BACK' } } }));
    act(() => mockSheet?.onClose());
    act(() => mockSheet?.onDismissed?.());
    expect(mockDispatch).not.toHaveBeenCalled();
  });
});
