import SkemaATanpaGuarantee from './WithoutGuarantee/SkemaA';
import SkemaAWithGuarantee from './WithGuarantee/SkemaA';
import SkemaBTanpaGuarantee from './WithoutGuarantee/SkemaB';
import SkemaBWithGuarantee from './WithGuarantee/SkemaB';
import SkemaCTanpaGuarantee from './WithoutGuarantee/SkemaC';
import SkemaCWithGuarantee from './WithGuarantee/SkemaC';
import SkemaDTanpaGuarantee from './WithoutGuarantee/SkemaD';
import SkemaDWithGuarantee from './WithGuarantee/SkemaD';

// Import dari TanpaGuarantee

// Import dari WithGuarantee

// import SkemaBWithGuarantee from './WithGuarantee/SkemaB';
// import SkemaCWithGuarantee from './WithGuarantee/SkemaC';
// import SkemaDWithGuarantee from './WithGuarantee/SkemaD';

/**
 * SkemaSelector Component
 *
 * Component untuk memilih dan render skema retensi yang sesuai
 * berdasarkan kombinasi flags dari database.
 *
 * Skema Identification:
 *
 * SKEMA A: Tanpa Guarantee, Potong Diakhir, Realisasi Tidak Sama (Max 94.5%)
 * - WithGuarantee = false
 * - WithPotongDiakhir = true
 * - RealisasiSama = false
 * - RealisasiTidakSama = true
 * - CustomMaxProgress = 94.5 atau ter-set
 *
 * SKEMA B: Potong Proporsional Penagihan, Realisasi Sama (100%)
 * - WithPotongProposional = true
 * - RealisasiSama = true
 * - RealisasiTidakSama = false
 * - Kumulatif progress: 100%
 * - WithGuarantee bisa true atau false
 *
 * SKEMA C: Potong Diakhir dengan Retensi Berdasarkan Nilai PO (ProjectValue)
 * - WithPotongDiakhir = true
 * - RealisasiTidakSama = true
 * - CustomMaxProgress IS SET (94.5 atau nilai lain)
 * - WithGuarantee bisa true atau false
 * - PEMBEDA: Menggunakan ProjectValue untuk perhitungan retensi
 *
 * SKEMA D: Potong Proporsional, Realisasi Tidak Sama
 * - WithPotongProposional = true
 * - RealisasiTidakSama = true
 * - WithGuarantee bisa true atau false
 */
const SkemaSelector = (props) => {
    const { data } = props;

    // Normalize boolean values from database
    const hasGuarantee = data?.WithGuarantee === true || data?.WithGuarantee === 'Y' || data?.WithGuarantee === 1;
    const hasPotongDiakhir =
        data?.WithPotongDiakhir === true || data?.WithPotongDiakhir === 'Y' || data?.WithPotongDiakhir === 1;
    const hasPotongProposional =
        data?.WithPotongProposional === true ||
        data?.WithPotongProposional === 'Y' ||
        data?.WithPotongProposional === 1;
    const isRealisasiSama = data?.RealisasiSama === true || data?.RealisasiSama === 'Y' || data?.RealisasiSama === 1;
    const isRealisasiTidakSama =
        data?.RealisasiTidakSama === true || data?.RealisasiTidakSama === 'Y' || data?.RealisasiTidakSama === 1;

    // CustomMaxProgress bisa berupa angka (94.5) atau string ('94.5')
    // Jika null, undefined, atau 0, maka dianggap tidak ter-set
    const customMaxProgressValue = data?.CustomMaxProgress;
    const hasCustomMaxProgress =
        customMaxProgressValue !== null &&
        customMaxProgressValue !== undefined &&
        customMaxProgressValue !== '' &&
        parseFloat(customMaxProgressValue) > 0;

    // Identify which skema to use
    let skemaType = null;

    if (hasPotongProposional && isRealisasiSama) {
        // SKEMA B: Potong Proporsional + Realisasi Sama (100%)
        // Nilai jasa sama dengan realisasi aktual
        skemaType = 'B';
    } else if (hasPotongProposional && isRealisasiTidakSama) {
        // SKEMA D: Potong Proporsional + Realisasi Tidak Sama
        // Priority: Paling tinggi karena paling spesifik
        skemaType = 'D';
    } else if (hasPotongDiakhir && isRealisasiTidakSama && hasCustomMaxProgress) {
        // SKEMA C: Potong Diakhir + Realisasi Tidak Sama + CustomMaxProgress SET
        // PEMBEDA UTAMA: CustomMaxProgress harus ter-set (94.5 atau nilai lain)
        // Menggunakan ProjectValue untuk perhitungan retensi
        skemaType = 'C';
    } else if (hasPotongDiakhir && isRealisasiSama) {
        // SKEMA A: Potong Diakhir + Realisasi Sama
        // Max 95% (atau CustomMaxProgress)
        skemaType = 'A';
    }

    // Debug log untuk identifikasi skema
    console.log('Skema Selector:', {
        hasGuarantee,
        hasPotongDiakhir,
        hasPotongProposional,
        isRealisasiSama,
        isRealisasiTidakSama,
        hasCustomMaxProgress,
        customMaxProgressValue: data?.CustomMaxProgress,
        identifiedSkema: skemaType,
    });

    // Render component berdasarkan skema yang teridentifikasi
    // Pilih dari folder WithGuarantee atau TanpaGuarantee berdasarkan hasGuarantee
    switch (skemaType) {
        case 'A':
            return hasGuarantee ? <SkemaAWithGuarantee {...props} /> : <SkemaATanpaGuarantee {...props} />;
        case 'B':
            return hasGuarantee ? <SkemaBWithGuarantee {...props} /> : <SkemaBTanpaGuarantee {...props} />; // WithGuarantee belum ada
        case 'C':
            return hasGuarantee ? <SkemaCWithGuarantee {...props} /> : <SkemaCTanpaGuarantee {...props} />; // WithGuarantee belum ada
        case 'D':
            return hasGuarantee ? <SkemaDWithGuarantee {...props} /> : <SkemaDTanpaGuarantee {...props} />; // WithGuarantee belum ada
        default:
            // Fallback jika tidak ada skema yang cocok
            console.warn('No matching skema found, using default display');
            return null;
    }
};

export default SkemaSelector;
