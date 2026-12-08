import { useState } from 'react';
import { ActivityIndicator, Image, Pressable, View } from 'react-native';
import { useQuery } from '@tanstack/react-query';
import { ImageOff } from 'lucide-react-native';
import { FullscreenImageViewer } from '@/components/ui/FullscreenImageViewer';
import { iconSize, ICON_STROKE_WIDTH, radius, useStyles, type Theme } from '@/theme';
import { useAppColors } from '@/theme/use-app-colors';
import { loadOpinionPhotoUri } from '../api/opinion-request.service';

const THUMB = 96;

/** Vignette d'une photo de demande d'avis, agrandie au toucher. */
export function OpinionRequestPhoto({ photoId }: { photoId: string }) {
  const styles = useStyles(buildStyles);
  const c = useAppColors();
  const [open, setOpen] = useState(false);
  const query = useQuery({
    queryKey: ['opinion-photo', photoId],
    queryFn: () => loadOpinionPhotoUri(photoId),
    staleTime: 0,
    gcTime: 0,
  });
  const uri = query.data ?? null;

  return (
    <>
      <Pressable
        style={styles.thumb}
        onPress={() => uri && setOpen(true)}
        disabled={!uri}
        accessibilityRole="imagebutton"
        accessibilityLabel="Agrandir la photo"
      >
        {query.isLoading ? (
          <ActivityIndicator color={c.textSecondary} />
        ) : uri ? (
          <Image source={{ uri }} style={styles.image} resizeMode="cover" />
        ) : (
          <View accessibilityLabel="Photo indisponible">
            <ImageOff size={iconSize.md} color={c.textSecondary} strokeWidth={ICON_STROKE_WIDTH} />
          </View>
        )}
      </Pressable>
      <FullscreenImageViewer visible={open} uri={uri} onClose={() => setOpen(false)} />
    </>
  );
}

function buildStyles({ colors: c }: Theme) {
  return {
    thumb: {
      width: THUMB,
      height: THUMB,
      borderRadius: radius.md,
      backgroundColor: c.surfaceAlt,
      overflow: 'hidden',
      alignItems: 'center',
      justifyContent: 'center',
    },
    image: { width: THUMB, height: THUMB },
  } as const;
}
