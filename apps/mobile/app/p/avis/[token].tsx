import { useLocalSearchParams } from 'expo-router';
import { PatientShareLinkScreen } from '@/features/patient-share/screens/PatientShareLinkScreen';

/** Lien universel `https://cary.bio/p/avis/{token}` : demande d’avis entre professionnels. */
export default function PatientShareOpinionLinkRoute() {
  const { token } = useLocalSearchParams<{ token?: string }>();
  return <PatientShareLinkScreen kind="opinion" token={typeof token === 'string' ? token : ''} />;
}
