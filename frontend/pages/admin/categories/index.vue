<template>
  <AppPageShell class="space-y-6">
    <template #pageHeader>
    <AppPageHeader :edge-bleed="false" 
      title="Catégories de soins"
      description="Les soins proposés, leurs icônes et leurs options."
    >
      <template #actions>
        <UButton color="primary" icon="i-lucide-plus" size="md" :on-click="openCreateModal">
          Nouvelle catégorie
        </UButton>
      </template>
    </AppPageHeader>
  </template>

    <SegmentedTabs v-model="typeFilter" label="Type de soin" :options="typeOptionsFilter" />

    <ListSkeleton v-if="loading" label="Chargement des catégories" />

    <UAlert v-else-if="loadError" color="error" variant="subtle" title="Impossible de charger les catégories">
      <template #actions><UButton color="neutral" variant="outline" @click="fetchCategories">Réessayer</UButton></template>
    </UAlert>
    <UEmpty
      v-else-if="filteredCategories.length === 0"
      icon="i-lucide-tags"
      title="Aucune catégorie"
      description="Aucune catégorie pour ce type de soin."
      :actions="[{ label: 'Nouvelle catégorie', icon: 'i-lucide-plus', onClick: openCreateModal }]"
    />

    <!-- Liste commune : toute la ligne ouvre la modification ; activation à droite, suppression dans le menu. -->
    <ul v-else class="divide-y divide-line overflow-hidden rounded-[18px] ring-1 ring-line dark:divide-gray-800 dark:ring-gray-800" role="list">
      <li v-for="cat in filteredCategories" :key="cat.id" class="flex items-center gap-3 px-4 py-3 hover:bg-mist/60 dark:hover:bg-gray-900/40">
        <button
          type="button"
          class="flex min-w-0 flex-1 items-center gap-3 rounded-md text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-900"
          :disabled="saving"
          @click="editCategory(cat)"
        >
          <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-full bg-mist dark:bg-gray-800" aria-hidden="true">
            <CareCategoryVisual
              :emoji="categoryListEmoji(cat)"
              :image-src="categoryListImageSrc(cat)"
              :icon-name="resolveCareIconFromCategory(cat)"
              icon-class="size-4 text-ink-soft"
              img-class="size-6 object-contain"
            />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block truncate font-display text-[15px] font-bold" :class="cat.is_active ? 'text-ink dark:text-white' : 'text-ink-soft'">{{ cat.name }}</span>
            <span class="block truncate text-[13px] text-ink-soft">{{ getTypeLabel(cat.type) }}<template v-if="cat.description"> · {{ cat.description }}</template></span>
          </span>
        </button>
        <UBadge v-if="!cat.is_active" color="neutral" variant="subtle" label="Désactivée" class="hidden shrink-0 sm:inline-flex" />
        <USwitch
          :model-value="!!cat.is_active"
          :aria-label="cat.is_active ? `Désactiver ${cat.name}` : `Activer ${cat.name}`"
          :disabled="togglingId === cat.id"
          @update:model-value="toggleCategory(cat)"
        />
        <UDropdownMenu
          :items="[
            [{ label: 'Modifier', icon: 'i-lucide-pencil', onSelect: () => editCategory(cat) }],
            [{ label: 'Supprimer', icon: 'i-lucide-trash-2', color: 'error', onSelect: () => confirmDelete(cat) }],
          ]"
        >
          <UButton color="neutral" variant="ghost" icon="i-lucide-ellipsis" :loading="deletingId === cat.id" :aria-label="`Actions sur ${cat.name}`" />
        </UDropdownMenu>
      </li>
    </ul>

    <!-- Modal Créer / Modifier : sections linéaires, scroll interne -->
    <ClientOnly>
      <Teleport to="body">
        <UModal v-model:open="showCreateModal" :ui="{ content: 'max-w-2xl w-full max-h-[min(92dvh,52rem)] flex flex-col overflow-hidden rounded-2xl' }">
          <template #content="{ close }">
            <UCard
              :ui="{
                root: 'flex flex-col max-h-[min(92dvh,52rem)] overflow-hidden divide-y divide-default shadow-none ring-0',
                header: 'p-5 sm:p-6 shrink-0',
                body: 'p-0 flex-1 flex flex-col min-h-0 overflow-hidden',
              }"
            >
              <template #header>
                <div class="flex items-start gap-3">
                  <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-primary-50 dark:bg-primary-950">
                    <CareCategoryVisual :image-src="modalCategoryImageSrc" :icon-name="getIconName(categoryForm.icon)" icon-class="size-6 text-primary-700" img-class="size-9 object-contain" />
                  </div>
                  <div class="min-w-0 flex-1 space-y-0.5">
                    <h2 class="text-xl font-semibold tracking-tight text-foreground leading-snug">
                      {{ editingCategory ? 'Modifier le soin' : 'Ajouter un soin' }}
                    </h2>
                    <p class="text-xs text-muted leading-relaxed">
                      {{ editingCategory ? 'Mettez à jour sa présentation et ses options.' : 'Créez un soin facile à reconnaître et à réserver.' }}
                    </p>
                  </div>
                  <UButton variant="ghost" color="neutral" icon="i-lucide-x" size="md" square class="shrink-0 min-h-11 min-w-11" aria-label="Fermer" :on-click="close" />
                </div>
              </template>
              <UForm :state="categoryForm" class="flex flex-1 flex-col min-h-0" @submit="saveCategory">
                <div class="flex-1 overflow-y-auto overflow-x-hidden">
                  <!-- ① Texte catalogue -->
                  <div class="px-5 py-5 space-y-3 sm:px-6 border-b border-default">
                    <p class="text-[13px] font-semibold text-ink-soft">Nom & description</p>
                    <UFormField label="Nom du soin" name="name" required class="w-full">
                      <UInput
                        v-model="categoryForm.name"
                        placeholder="Ex. Bilan sanguin, pansement…"
                        size="md"
                        class="w-full"
                      />
                    </UFormField>
                    <UFormField
                      label="Description"
                      name="description"
                      description="Facultatif, affichée si renseignée."
                      class="w-full"
                      :ui="{ description: 'text-xs text-muted leading-snug' }"
                    >
                      <UTextarea
                        v-model="categoryForm.description"
                        placeholder="Une phrase qui aide le patient à choisir"
                        :rows="2"
                        autoresize
                        :maxrows="4"
                        class="w-full"
                        size="md"
                      />
                    </UFormField>
                  </div>

                  <!-- ② Type -->
                  <div class="px-5 py-5 space-y-2.5 sm:px-6 border-b border-default">
                    <p class="text-[13px] font-semibold text-ink-soft">Type</p>
                    <UFormField label="Nature du rendez-vous" name="type" required class="w-full" :ui="{ label: 'text-xs font-medium text-muted' }">
                      <div class="flex flex-wrap gap-1.5">
                        <UButton
                          v-for="t in typeOptionsForm"
                          :key="t.value"
                          type="button"
                          :variant="categoryForm.type === t.value ? 'solid' : 'outline'"
                          :color="categoryForm.type === t.value ? 'primary' : 'neutral'"
                          size="md"
                          class="rounded-lg px-3"
                          :on-click="() => { categoryForm.type = t.value }"
                        >
                          {{ t.label }}
                        </UButton>
                      </div>
                    </UFormField>
                  </div>

                  <!-- ③ Apparence -->
                  <div class="px-5 py-5 space-y-3 sm:px-6 border-b border-default">
                    <p class="text-[13px] font-semibold text-ink-soft">Apparence</p>
                    <UFormField
                      name="icon"
                      label="Icône du soin"
                      description="Facultatif : pictogramme de secours, affiché seulement si l’image du soin ne peut pas être chargée. L’illustration 3D reste l’image par défaut."
                      class="w-full"
                      :ui="{ label: 'text-xs font-medium text-muted', description: 'text-xs text-muted leading-snug' }"
                    >
                      <USelectMenu
                        v-model="categoryForm.icon"
                        :items="iconSelectItems"
                        value-key="value"
                        :search-input="{ placeholder: 'Rechercher une icône…' }"
                        :filter-fields="['label']"
                        placeholder="Choisir une icône"
                        size="md"
                        class="w-full"
                      >
                        <template #leading>
                          <UIcon
                            :name="categoryForm.icon ? getIconName(categoryForm.icon) : 'i-lucide-sparkles'"
                            :class="categoryForm.icon ? 'w-4 h-4 text-primary-500' : 'w-4 h-4 text-muted'"
                          />
                        </template>
                        <template #item="{ item }">
                          <div class="flex items-center gap-2.5 py-1">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-muted/50">
                              <UIcon :name="getIconName(item.value)" class="w-4 h-4 text-muted" />
                            </div>
                            <span class="text-sm font-medium">{{ item.label }}</span>
                          </div>
                        </template>
                      </USelectMenu>
                    </UFormField>

                    <UFormField
                      label="Image personnalisée"
                      name="category_image"
                      description="JPEG, PNG, WebP ou GIF · max 2 Mo — remplace l’illustration 3D du soin."
                      class="w-full"
                      :ui="{
                        label: 'text-xs font-medium text-muted',
                        description: 'text-xs text-muted leading-snug',
                      }"
                    >
                      <div class="flex items-start gap-3">
                        <input
                          ref="categoryImageInputRef"
                          type="file"
                          accept="image/jpeg,image/png,image/webp,image/gif"
                          class="hidden"
                          @change="onCategoryImageFileChange"
                        />
                        <div
                          class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-default bg-muted/30 dark:bg-muted/20"
                        >
                          <CareCategoryVisual
                            :emoji="modalCategoryEmoji"
                            :image-src="modalCategoryImageSrc"
                            :icon-name="getIconName(categoryForm.icon)"
                            icon-class="h-6 w-6 text-muted"
                            img-class="h-9 w-9 object-contain"
                          />
                        </div>
                        <div class="flex min-w-0 flex-1 flex-wrap gap-2">
                          <UButton
                            type="button"
                            size="md"
                            variant="outline"
                            color="neutral"
                            icon="i-lucide-image-plus"
                            :on-click="() => categoryImageInputRef?.click()"
                          >
                            Choisir
                          </UButton>
                          <UButton
                            v-if="pendingImageFile || editingCategory?.image_url"
                            type="button"
                            size="md"
                            variant="ghost"
                            color="error"
                            icon="i-lucide-trash-2"
                            :disabled="uploadingImage"
                            :on-click="removeCategoryImageAction"
                          >
                            Retirer
                          </UButton>
                        </div>
                      </div>
                    </UFormField>
                  </div>

                  <!-- ④ Statut -->
                  <div class="px-5 py-5 sm:px-6 border-b border-default">
                    <div class="flex items-center justify-between gap-4">
                      <div class="min-w-0 space-y-0.5">
                        <p class="text-[13px] font-semibold text-ink-soft">Statut</p>
                        <p class="text-xs text-muted">Visible dans les listes si actif.</p>
                      </div>
                      <div class="flex shrink-0 items-center gap-2">
                        <USwitch v-model="categoryForm.is_active" size="md" />
                        <span class="text-xs font-medium text-foreground">{{ categoryForm.is_active ? 'Actif' : 'Inactif' }}</span>
                      </div>
                    </div>
                  </div>

                  <!-- ④ bis Parcours patient : documents prescription -->
                  <div class="px-5 py-5 sm:px-6 border-b border-default">
                    <div class="flex items-center justify-between gap-4">
                      <div class="min-w-0 space-y-0.5">
                        <p class="text-[13px] font-semibold text-ink-soft">Documents prescription</p>
                        <p class="text-xs text-muted leading-relaxed">
                          Si activé : l’ordonnance et l’« autre prescription » ne sont pas demandés (wizard RDV patient, formulaires).
                        </p>
                      </div>
                      <div class="flex shrink-0 items-center gap-2">
                        <USwitch v-model="categoryForm.skip_prescription_documents" size="md" />
                        <span class="text-xs font-medium text-foreground">{{ categoryForm.skip_prescription_documents ? 'Masqués' : 'Demandés' }}</span>
                      </div>
                    </div>
                  </div>

                  <!-- ⑤ Options formulaire RDV -->
                  <div class="px-5 py-5 space-y-2.5 sm:px-6">
                    <div class="flex items-start justify-between gap-3">
                      <div class="min-w-0 space-y-1">
                        <p class="text-[13px] font-semibold text-ink-soft">Champs lors du RDV</p>
                        <p class="text-xs text-muted leading-relaxed">
                          Options affichées sous ce soin (ex. type de plaie).
                        </p>
                      </div>
                      <UButton
                        type="button"
                        variant="outline"
                        size="xs"
                        icon="i-lucide-plus"
                        class="shrink-0"
                        :on-click="addCategoryOption"
                      >
                        Ajouter
                      </UButton>
                    </div>

                    <ul v-if="categoryForm.options.length" class="space-y-0 divide-y divide-default rounded-lg border border-default overflow-hidden" role="list">
                      <li
                        v-for="(opt, idx) in categoryForm.options"
                        :key="idx"
                        class="bg-muted/20 dark:bg-muted/10 px-3 py-2.5 space-y-2"
                      >
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-2">
                          <span class="text-xs font-mono tabular-nums text-muted w-6 shrink-0">{{ idx + 1 }}.</span>
                          <UInput
                            v-model="opt.option_key"
                            placeholder="clé_technique"
                            size="md"
                            class="w-[9.25rem] min-w-[7rem]"
                          />
                          <UInput
                            v-model="opt.label"
                            placeholder="Libellé affiché"
                            size="md"
                            class="min-w-[10rem] flex-1"
                          />
                          <UButton
                            type="button"
                            variant="ghost"
                            color="error"
                            size="xs"
                            square
                            icon="i-lucide-trash-2"
                            aria-label="Supprimer l’option"
                            class="ml-auto sm:ml-0"
                            :on-click="() => removeCategoryOption(idx)"
                          />
                        </div>
                        <div class="flex flex-wrap items-start gap-2 pl-0 sm:pl-8">
                          <USelect
                            v-model="opt.field_type"
                            :items="[
                              { label: 'Liste', value: 'select' },
                              { label: 'Texte', value: 'text' },
                              { label: 'Nombre', value: 'number' },
                            ]"
                            value-key="value"
                            size="md"
                            class="w-[7.75rem]"
                          />
                          <div class="flex items-center gap-1.5">
                            <USwitch v-model="opt.is_required" size="xs" />
                            <span class="text-xs text-muted whitespace-nowrap">Obligatoire</span>
                          </div>
                        </div>
                        <UTextarea
                          v-if="opt.field_type === 'select'"
                          v-model="opt.optionsText"
                          placeholder="Une valeur par ligne"
                          :rows="2"
                          size="md"
                          class="w-full sm:max-w-none"
                        />
                      </li>
                    </ul>
                    <p v-else class="rounded-lg border border-dashed border-default px-3 py-3 text-center text-xs text-muted">
                      Aucune option — le patient verra uniquement le libellé du soin.
                    </p>
                  </div>
                </div>

                <div class="flex shrink-0 items-center justify-end gap-3 border-t border-default bg-default px-5 py-5 sm:px-6">
                  <UButton variant="ghost" color="neutral" size="md" :on-click="close">
                    Annuler
                  </UButton>
                  <UButton type="submit" color="primary" size="md" :loading="saving || uploadingImage">
                    {{ editingCategory ? 'Enregistrer' : 'Créer' }}
                  </UButton>
                </div>
              </UForm>
            </UCard>
          </template>
        </UModal>
      </Teleport>
    </ClientOnly>

    <!-- Modal confirmation suppression -->
    <UModal v-model:open="showDeleteModal" :ui="{ content: 'max-w-sm w-full' }">
      <template #content>
        <UCard>
          <template #header>
            <div class="flex items-center gap-3">
              <div class="flex items-center justify-center w-10 h-10 rounded-full bg-error-100 dark:bg-error-900/40">
                <UIcon name="i-lucide-trash-2" class="w-5 h-5 text-error-600 dark:text-error-400" />
              </div>
              <div>
                <h3 class="font-normal text-foreground">Supprimer la catégorie</h3>
                <p class="text-sm text-muted mt-0.5">Cette action est irréversible.</p>
              </div>
            </div>
          </template>
          <p class="text-sm text-muted">
            Êtes-vous sûr de vouloir supprimer <strong>{{ categoryToDelete?.name }}</strong> ?
          </p>
          <template #footer>
            <div class="flex justify-end gap-2">
              <UButton variant="ghost" color="neutral" :on-click="() => { showDeleteModal = false }">
                Annuler
              </UButton>
              <UButton color="error" :loading="deletingId !== null" :on-click="doDelete">
                Supprimer
              </UButton>
            </div>
          </template>
        </UCard>
      </template>
    </UModal>
  </AppPageShell>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'dashboard',
  middleware: ['auth', 'role'],
  role: ['super_admin'],
});

useHead({ title: 'Catégories – Cary' });

import { apiFetch } from '~/utils/api';
import { careCategoryEmojiForCategory, isCareCategoryEmoji } from '@oneandlab/shared-utils';
import { resolveCareCategoryImageSrc, resolveCareIconFromCategory } from '~/utils/care-icons';
const toast = useAppToast();

const categories = ref<any[]>([]);
const loading = ref(true);
const loadError = ref(false);
const saving = ref(false);
const togglingId = ref<string | null>(null);
const deletingId = ref<string | null>(null);
const typeFilter = ref('all');
const showCreateModal = ref(false);
const showDeleteModal = ref(false);
const editingCategory = ref<any>(null);
const categoryToDelete = ref<any>(null);

const categoryImageInputRef = ref<HTMLInputElement | null>(null);
const pendingImageFile = ref<File | null>(null);
const pendingImageObjectUrl = ref<string | null>(null);
const uploadingImage = ref(false);

const config = useRuntimeConfig();

const typeOptionsFilter = [
  { label: 'Toutes', value: 'all' },
  { label: 'Prélèvement', value: 'blood_test' },
  { label: 'Soins infirmiers', value: 'nursing' },
];

const typeOptionsForm = [
  { label: 'Prélèvement', value: 'blood_test' },
  { label: 'Soins infirmiers', value: 'nursing' },
];

// Icônes Lucide limitées au médical / soins
const LUCIDE_MEDICAL_ICON_NAMES = [
  'activity', 'ambulance', 'bandage', 'beaker', 'heart', 'heart-pulse', 'stethoscope', 'syringe', 'pill', 'thermometer',
  'bone', 'brain', 'eye', 'ear', 'hand-heart', 'baby', 'user-round', 'droplet', 'flask-conical', 'test-tubes',
  'microscope', 'scan', 'scan-heart', 'apple', 'carrot', 'clipboard-list', 'file-text', 'file',
  'hospital', 'cross', 'briefcase-medical', 'badge-check', 'tag', 'tags',
];

// Set "Medical Icons" (Iconify) — icônes médicales
const MEDICAL_ICON_NAMES = [
  'first-aid', 'ambulance', 'hospital', 'emergency', 'pharmacy', 'laboratory', 'surgery', 'dental', 'dermatology',
  'cardiology', 'neurology', 'oncology', 'pediatrics', 'pathology', 'radiology', 'anesthesia', 'physical-therapy',
  'mental-health', 'nutrition', 'immunizations', 'infectious-diseases', 'internal-medicine', 'ophthalmology',
  'ear-nose-throat', 'kidney', 'mammography', 'ultrasound', 'medical-records', 'health-education', 'health-services',
  'inpatient', 'outpatient', 'intensive-care', 'labor-delivery', 'nursery', 'womens-health', 'genetics',
  'diabetes-education', 'hearing-assistance', 'medical-library', 'billing', 'registration', 'waiting-area',
  'care-staff-area', 'administration', 'accessibility', 'alternative-complementary', 'cath-lab', 'family-practice',
  'imaging-alternative-ct', 'imaging-alternative-mri', 'imaging-alternative-pet', 'respiratory', 'mri-pet',
];

// Set "Health Icons" (Iconify) — 2000+ icônes santé / soins
const HEALTH_ICON_NAMES = [
  'syringe', 'stethoscope', 'thermometer', 'test-tubes', 'microscope', 'medicine-mortar', 'medicine-bottle',
  'hospital', 'doctor', 'nurse', 'health-worker', 'blood-drop', 'heart-organ', 'xray', 'wheelchair', 'crutches',
  'bandage-adhesive', 'medicines', 'pill-1', 'nutrition', 'exercise', 'walking', 'running', 'weight',
  'intravenous-bag', 'pulse-oximeter', 'defibrillator', 'blood-pressure-monitor', 'ultrasound-scanner',
  'tooth', 'ear', 'eye', 'lungs', 'kidneys', 'stomach', 'bladder', 'skeleton', 'joints',
  'pediatrics', 'cardiology', 'oncology', 'radiology', 'general-surgery', 'gynecology', 'urology',
  'outpatient', 'inpatient', 'intensive-care-unit', 'emergency-post', 'ambulatory-clinic',
  'syringe-vaccine', 'ppe-face-mask', 'ppe-sanitizer',
];

// Set "Covid Icons" (Iconify) — vaccins, symptômes, protection
const COVID_ICON_NAMES = [
  'vaccine-protection-syringe', 'vaccine-protection-face-mask-1', 'vaccine-protection-wash-hands',
  'vaccine-protection-shield', 'vaccine-protection-infrared-thermometer-gun', 'vaccine-protection-medicine-pill',
  'symptoms-fever', 'symptoms-cold-fever', 'symptoms-virus-headache-1', 'personal-hygiene-hand-sanitizer-spray',
  'quarantine-place-hospital', 'virus-lab-research-syringe', 'virus-lab-research-test-tube',
];

/** Retourne le nom d’icône pour UIcon (rétrocompat: anciennes valeurs sans préfixe = Lucide) */
function getIconName(icon: string | null | undefined): string {
  return resolveCareIconFromCategory({ icon, type: categoryForm.value.type || 'nursing' });
}

function iconLabel(prefix: string, name: string): string {
  return prefix + ' · ' + name.replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

const iconSelectItems = computed(() => {
  const lucide = LUCIDE_MEDICAL_ICON_NAMES.map((name) => ({
    value: name,
    label: iconLabel('Lucide', name),
  }));
  const medical = MEDICAL_ICON_NAMES.map((name) => ({
    value: 'medical-icon:' + name,
    label: iconLabel('Medical', name),
  }));
  const health = HEALTH_ICON_NAMES.map((name) => ({
    value: 'healthicons:' + name,
    label: iconLabel('Health', name),
  }));
  const covid = COVID_ICON_NAMES.map((name) => ({
    value: 'covid:' + name,
    label: iconLabel('Covid', name),
  }));
  return [...lucide, ...medical, ...health, ...covid];
});

const categoryForm = ref<{
  name: string;
  description: string;
  type: string;
  icon: string;
  is_active: boolean;
  skip_prescription_documents: boolean;
  options: Array<{ option_key: string; label: string; field_type: string; options?: { value: string; label: string }[]; optionsText?: string; is_required: boolean }>;
}>({
  name: '',
  description: '',
  type: 'blood_test',
  icon: '',
  is_active: true,
  skip_prescription_documents: false,
  options: [],
});

function addCategoryOption() {
  categoryForm.value.options.push({
    option_key: '',
    label: '',
    field_type: 'select',
    options: [],
    optionsText: '',
    is_required: false,
  });
}

function removeCategoryOption(idx: number) {
  categoryForm.value.options.splice(idx, 1);
}

function optionsTextToArray(text: string): { value: string; label: string }[] {
  if (!text || typeof text !== 'string') return [];
  return text
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)
    .map((line) => {
      const colonIdx = line.indexOf(':');
      if (colonIdx > 0) {
        return { value: line.slice(0, colonIdx).trim().replace(/\s+/g, '_').toLowerCase(), label: line.slice(colonIdx + 1).trim() };
      }
      const slug = line.replace(/\s+/g, '_').toLowerCase().replace(/[^a-z0-9_]/g, '');
      return { value: slug || line, label: line };
    });
}

function optionsArrayToText(opts: { value: string; label: string }[] | null | undefined): string {
  if (!opts || !Array.isArray(opts)) return '';
  return opts.map((o) => (o.value === o.label ? o.label : `${o.value}:${o.label}`)).join('\n');
}

const filteredCategories = computed(() => {
  if (typeFilter.value === 'all') return categories.value;
  return categories.value.filter((c) => c.type === typeFilter.value);
});

function revokePendingImagePreview() {
  if (pendingImageObjectUrl.value) {
    URL.revokeObjectURL(pendingImageObjectUrl.value);
    pendingImageObjectUrl.value = null;
  }
}

onUnmounted(() => {
  revokePendingImagePreview();
});

function categoryListEmoji(cat: { name?: string; icon?: string | null; type?: string; image_url?: string | null }): string | null {
  if (cat?.image_url) return null;
  const e = careCategoryEmojiForCategory({
    name: cat?.name,
    icon: cat?.icon,
    type: cat?.type ?? 'nursing',
  });
  return e || null;
}

function categoryListImageSrc(cat: any): string | null {
  return resolveCareCategoryImageSrc(cat?.image_url ?? null, config.public.apiBase, cat);
}

const modalCategoryEmoji = computed((): string | null => {
  if (pendingImageObjectUrl.value || modalCategoryImageSrc.value) return null;
  const e = careCategoryEmojiForCategory({
    name: categoryForm.value.name,
    icon: categoryForm.value.icon,
    type: categoryForm.value.type,
  });
  return e || null;
});

const modalCategoryImageSrc = computed(() => {
  if (pendingImageObjectUrl.value) return pendingImageObjectUrl.value;
  return resolveCareCategoryImageSrc(editingCategory.value?.image_url ?? null, config.public.apiBase, categoryForm.value);
});

function onCategoryImageFileChange(e: Event) {
  const el = e.target as HTMLInputElement;
  const file = el.files?.[0];
  el.value = '';
  if (!file) return;
  if (!['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type) || file.size > 2 * 1024 * 1024) {
    toast.add({ title: 'Image non acceptée', description: 'Choisissez un JPEG, PNG, WebP ou GIF de moins de 2 Mo.', color: 'red' });
    return;
  }
  revokePendingImagePreview();
  pendingImageFile.value = file;
  pendingImageObjectUrl.value = URL.createObjectURL(file);
}

function clearSelectedCategoryImageFile() {
  pendingImageFile.value = null;
  revokePendingImagePreview();
}

async function removeStoredCategoryImage() {
  if (!editingCategory.value?.id) return;
  try {
    const response = await apiFetch(`/categories/${editingCategory.value.id}`, {
      method: 'PUT',
      body: { image_url: '' },
    });
    if (response.success) {
      toast.add({ title: 'Image supprimée', color: 'green' });
      editingCategory.value = { ...editingCategory.value, image_url: null };
      await fetchCategories();
    } else {
      toast.add({ title: 'Erreur', description: response.error, color: 'red' });
    }
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message, color: 'red' });
  }
}

async function removeCategoryImageAction() {
  if (pendingImageFile.value) {
    clearSelectedCategoryImageFile();
    return;
  }
  await removeStoredCategoryImage();
}

async function uploadPendingCategoryImage(categoryId: string) {
  const file = pendingImageFile.value;
  if (!file || !categoryId) return;
  uploadingImage.value = true;
  try {
    const fd = new FormData();
    fd.append('category_id', categoryId);
    fd.append('file', file);
    const response = await apiFetch('/categories/upload-image', { method: 'POST', body: fd });
    if (!response.success) {
      throw new Error(response.error || 'Échec upload');
    }
    clearSelectedCategoryImageFile();
  } finally {
    uploadingImage.value = false;
  }
}

function getTypeLabel(type: string) {
  return type === 'blood_test' ? 'Prélèvement' : 'Soins infirmiers';
}

const openCreateModal = () => {
  editingCategory.value = null;
  clearSelectedCategoryImageFile();
  categoryForm.value = {
    name: '',
    description: '',
    type: 'blood_test',
    icon: '',
    is_active: true,
    skip_prescription_documents: false,
    options: [],
  };
  showCreateModal.value = true;
};

async function fetchCategories() {
  loading.value = true;
  loadError.value = false;
  try {
    const response = await apiFetch('/categories?include_inactive=true', { method: 'GET' });
    if (!response.success || !Array.isArray(response.data)) throw new Error('Chargement impossible');
    categories.value = response.data.map((category: any) => ({ ...category, is_active: Number(category.is_active) === 1 }));
  } catch (error) {
    loadError.value = true;
  } finally {
    loading.value = false;
  }
}

function editCategory(category: any) {
  editingCategory.value = category;
  clearSelectedCategoryImageFile();
  const opts = (category.options || []).map((o: any) => ({
    option_key: o.option_key || '',
    label: o.label || '',
    field_type: o.field_type || 'select',
    options: o.options || [],
    optionsText: optionsArrayToText(o.options),
    is_required: !!o.is_required,
  }));
  categoryForm.value = {
    name: category.name,
    description: category.description || '',
    type: category.type,
    icon: category.icon || '',
    is_active: category.is_active,
    skip_prescription_documents: !!category.skip_prescription_documents,
    options: opts.length ? opts : [],
  };
  showCreateModal.value = true;
}

async function toggleCategory(category: any) {
  togglingId.value = category.id;
  try {
    const response = await apiFetch(`/categories/${category.id}`, {
      method: 'PUT',
      body: { is_active: !category.is_active },
    });
    if (response.success) {
      toast.add({ title: category.is_active ? 'Catégorie désactivée' : 'Catégorie activée', color: 'green' });
      await fetchCategories();
    } else {
      toast.add({ title: 'Erreur', description: response.error, color: 'red' });
    }
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message, color: 'red' });
  } finally {
    togglingId.value = null;
  }
}

function confirmDelete(category: any) {
  categoryToDelete.value = category;
  showDeleteModal.value = true;
}

async function doDelete() {
  if (!categoryToDelete.value) return;
  deletingId.value = categoryToDelete.value.id;
  try {
    const response = await apiFetch(`/categories/${categoryToDelete.value.id}`, { method: 'DELETE' });
    if (response.success) {
      toast.add({ title: 'Catégorie supprimée', color: 'green' });
      showDeleteModal.value = false;
      categoryToDelete.value = null;
      await fetchCategories();
    } else {
      toast.add({ title: 'Erreur', description: response.error, color: 'red' });
    }
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message, color: 'red' });
  } finally {
    deletingId.value = null;
  }
}

async function saveCategory() {
  if (!categoryForm.value.name?.trim()) {
    toast.add({ title: 'Nom requis', description: 'Saisissez le nom du soin.', color: 'red' });
    return;
  }
  saving.value = true;
  try {
    const optionsPayload = (categoryForm.value.options || [])
      .filter((o) => o.option_key?.trim() && o.label?.trim())
      .map((o, idx) => ({
        option_key: o.option_key.trim(),
        label: o.label.trim(),
        field_type: o.field_type || 'select',
        options: o.field_type === 'select' ? optionsTextToArray(o.optionsText || '') : undefined,
        is_required: !!o.is_required,
        sort_order: idx,
      }));

    const body = {
      name: categoryForm.value.name.trim(),
      description: categoryForm.value.description?.trim() || '',
      type: categoryForm.value.type,
      icon: categoryForm.value.icon || null,
      is_active: !!categoryForm.value.is_active,
      skip_prescription_documents: !!categoryForm.value.skip_prescription_documents,
      options: optionsPayload,
    };
    if (editingCategory.value) {
      const catId = editingCategory.value.id as string;
      const response = await apiFetch(`/categories/${catId}`, { method: 'PUT', body });
      if (response.success) {
        let imageWarn = '';
        if (pendingImageFile.value) {
          try {
            await uploadPendingCategoryImage(catId);
          } catch (e: any) {
            imageWarn = e.message || 'erreur';
          }
        }
        if (imageWarn) {
          toast.add({
            title: 'Catégorie modifiée',
            description: 'Image non enregistrée : ' + imageWarn,
            color: 'amber',
          });
        } else {
          toast.add({ title: 'Catégorie modifiée', color: 'green' });
        }
        showCreateModal.value = false;
        editingCategory.value = null;
        await fetchCategories();
      } else {
        toast.add({ title: 'Erreur', description: response.error, color: 'red' });
      }
    } else {
      const response = await apiFetch('/categories', { method: 'POST', body });
      if (response.success) {
        const newId = response.data?.id as string | undefined;
        let imageWarn = '';
        if (newId && pendingImageFile.value) {
          try {
            await uploadPendingCategoryImage(newId);
          } catch (e: any) {
            imageWarn = e.message || 'erreur';
          }
        }
        if (imageWarn) {
          toast.add({
            title: 'Catégorie créée',
            description: 'Image non enregistrée : ' + imageWarn,
            color: 'amber',
          });
        } else {
          toast.add({ title: 'Catégorie créée', color: 'green' });
        }
        showCreateModal.value = false;
        await fetchCategories();
      } else {
        toast.add({ title: 'Erreur', description: response.error, color: 'red' });
      }
    }
  } catch (error: any) {
    toast.add({ title: 'Erreur', description: error.message, color: 'red' });
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  fetchCategories();
});
</script>
