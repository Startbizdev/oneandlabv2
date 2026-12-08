import { useLocalSearchParams } from 'expo-router';
import { PatientShareLinkScreen } from '@/features/patient-share/screens/PatientShareLinkScreen';

/** Lien universel `https://cary.bio/p/fiche/{token}` : fiche patient partagée entre professionnels. */
export default function PatientShareRecordLinkRoute() {
  const { token } = useLocalSearchParams<{ token?: string }>();
  return <PatientShareLinkScreen kind="record" token={typeof token === 'string' ? token : ''} />;
}
