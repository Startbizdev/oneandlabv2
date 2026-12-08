import { Pressable } from 'react-native';
import { ToggleSwitch } from '@/components/ui/ToggleSwitch';
import { AppText, MIN_TOUCH_TARGET, spacing, useStyles, type Theme } from '@/theme';

type Props = { label: string; value: boolean; onChange: (v: boolean) => void; disabled?: boolean };

/** Libellé + interrupteur, toute la ligne est cliquable. */
export function ShareToggleRow({ label, value, onChange, disabled }: Props) {
  const styles = useStyles(buildStyles);
  return (
    <Pressable
      style={styles.row}
      onPress={() => !disabled && onChange(!value)}
      accessibilityRole="switch"
      accessibilityState={{ checked: value, disabled: !!disabled }}
      accessibilityLabel={label}
    >
      <AppText style={styles.label}>{label}</AppText>
      <ToggleSwitch value={value} onValueChange={onChange} disabled={disabled} accessibilityLabel={label} />
    </Pressable>
  );
}

function buildStyles(_t: Theme) {
  return {
    row: { flexDirection: 'row', alignItems: 'center', gap: spacing[3], minHeight: MIN_TOUCH_TARGET },
    label: { flex: 1, minWidth: 0 },
  } as const;
}
