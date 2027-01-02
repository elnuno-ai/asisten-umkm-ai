
    function appData() {
      return {
        activeTab: 'home',
        activeBab: 0,
        isLoggedIn: false,
        hasRegisteredProfile: false,
        promptSubTab: 'generator',
        isPremium: false,
        showUnlockModal: false,
        licenseInput: '',
        copiedPromptIdx: null,
        caraPakaiOpen: true,

        // Landing Home
        faqOpen: 0,
        landingFaqs: [
          {
            q: 'Apakah cocok untuk yang baru punya ide?',
            a: 'Sangat cocok! Di Fase 1 (Validasi & Fondasi), kamu langsung dipandu melakukan riset pasar, menyusun daftar aksi 7 hari pertama, hingga menghitung HPP agar produkmu siap jual tanpa risiko rugi.'
          },
          {
            q: 'Apakah perlu bayar langganan bulanan?',
            a: 'Tidak. Paket Gratis bisa dipakai selamanya dengan Rp 0. Paket Premium cukup sekali bayar Rp 59.000 (harga promo dari Rp 99.000) untuk akses selamanya tanpa biaya bulanan.'
          },
          {
            q: 'Kenapa perlu verifikasi email?',
            a: 'Verifikasi email memastikan akun milikmu aktif dan melindungi akses ke Prompt Bab 1-5, Bonus & Tools, serta Member Area. Setelah mendaftar, buka link verifikasi yang dikirim ke email kamu (pada mode lokal, link tertulis di api/mail.log).'
          },
          {
            q: 'Bagaimana cara pakai prompt-nya?',
            a: 'Isi Profil Bisnis sekali, pilih bab atau kebutuhan, lalu klik Salin Prompt. Khusus pengguna Premium, kamu juga bisa langsung klik Tanya AI (Gemini) dan melihat hasilnya di dalam aplikasi tanpa keluar.'
          },
          {
            q: 'Apakah bisa dapat komisi dari afiliasi?',
            a: 'Bisa! Setiap member terverifikasi mendapatkan akses ke Program Afiliasi Member lengkap dengan link referral khusus untuk dibagikan ke sesama pelaku UMKM.'
          }
        ],

        // Blog & lead magnet
        blogView: 'index',
        blogFilter: 'all',
        blogSelectedPost: null,
        blogLeadEmail: '',
        blogLeadMessage: '',
        blogLeadError: '',
        blogAds: {},
        blogPosts: [
          {
            id: 'hitung-hpp-umkm',
            type: 'artikel',
            label: 'Keuangan',
            title: 'Panduan Menghitung HPP untuk UMKM Kuliner',
            excerpt: 'Langkah praktis menghitung biaya bahan, tenaga kerja, dan overhead agar harga jual tidak rugi.',
            date: 'Artikel Contoh',
            readTime: '5 menit',
            icon: 'fa-solid fa-calculator',
            body: 'Ini adalah halaman contoh artikel. Konten lengkap akan diisi di sini.\n\nGunakan Kalkulator HPP di Dashboard untuk mulai menghitung biaya bahan baku, tenaga kerja, dan overhead per batch.\n\nTambahkan studi kasus usaha nyata dan tips margin saat artikel final dipublikasikan.'
          },
          {
            id: 'pisahkan-uang-usaha',
            type: 'artikel',
            label: 'Arus Kas',
            title: 'Cara Memisahkan Uang Usaha dan Uang Pribadi',
            excerpt: 'Kebiasaan sederhana agar arus kas bisnis lebih sehat dan mudah dievaluasi tiap bulan.',
            date: 'Artikel Contoh',
            readTime: '4 menit',
            icon: 'fa-solid fa-wallet',
            body: 'Ini adalah halaman contoh artikel. Konten lengkap akan diisi di sini.\n\nPisahkan rekening atau dompet digital usaha dari kebutuhan pribadi agar laba terlihat jelas.\n\nGunakan Catatan Keuangan di aplikasi untuk mencatat pemasukan dan pengeluaran harian.'
          },
          {
            id: 'workshop-peta-jalan',
            type: 'event',
            label: 'Event',
            title: 'Workshop Online: Menyusun Peta Jalan Bisnis 2026',
            excerpt: 'Sesi interaktif memetakan fase bisnis dan menyusun prioritas 90 hari pertama.',
            date: 'Segera diumumkan',
            readTime: 'Online',
            eventDate: 'Tanggal segera diumumkan',
            location: 'Online (Zoom)',
            icon: 'fa-solid fa-calendar-days',
            body: 'Ini adalah halaman contoh event. Konten lengkap akan diisi di sini.\n\nDetail acara, narasumber, dan tautan pendaftaran akan ditambahkan saat jadwal final dirilis.'
          },
          {
            id: 'kelas-wa-marketing',
            type: 'event',
            label: 'Event',
            title: 'Kelas Praktis: Promosi WhatsApp yang Menjual',
            excerpt: 'Template pesan, jadwal follow-up, dan cara mengukur hasil promosi WA.',
            date: 'Segera diumumkan',
            readTime: 'Online',
            eventDate: 'Tanggal segera diumumkan',
            location: 'Online (Zoom)',
            icon: 'fa-brands fa-whatsapp',
            body: 'Ini adalah halaman contoh event. Konten lengkap akan diisi di sini.\n\nMateri akan mencakup template broadcast promo, pesan follow-up, dan pesan upsell yang sopan.'
          }
        ],

        // Accounting ledger state
        accounting: {
          transactions: [],
          nextId: 1,
          form: { keterangan: '', debet: '', kredit: '' },
          filterDate: new Date().toISOString().split('T')[0],
          reportMode: 'daily',
          reportStart: '',
          reportEnd: ''
        },

        // Profil bisnis (localStorage auto-fill)
        showProfileModal: false,
        profileSavedToast: false,
        businessProfile: {
          namaBisnis: '',
          jenisUsaha: '',
          produkUtama: '',
          lokasi: '',
          targetPembeli: '',
          hargaJual: '',
          keunggulan: '',
          toneKomunikasi: '',
          channel: ''
        },
        toneOptions: [
          'Ramah & Hangat',
          'Profesional & Formal',
          'Santai & Akrab',
          'Energik & Persuasif',
          'Elegan & Premium'
        ],
        profileFieldMap: {
          namaBisnis: ['namaBisnis', 'namaBrand'],
          jenisUsaha: ['jenisUsaha', 'kategori', 'niche'],
          lokasi: ['lokasi', 'area'],
          targetPembeli: ['target', 'targetPembeli', 'targetAudience', 'pelanggan'],
          produkUtama: ['produk', 'produkUnggulan'],
          hargaJual: ['harga'],
          keunggulan: ['keunggulan'],
          toneKomunikasi: ['toneKomunikasi'],
          channel: ['channel', 'saluran', 'platform', 'titikKontak']
        },

        // Diagnosis awal (wizard 5 pertanyaan)
        showDiagnosisModal: false,
        diagnosisStep: 0,
        diagnosisAnswers: [null, null, null, null, null],
        diagnosisResult: null,
        currentPhase: null,
        diagnosisQuestions: [
          {
            q: 'Kondisi usaha saat ini?',
            options: [
              { label: 'Baru ide / belum mulai', score: 0 },
              { label: 'Sudah jalan tapi sepi', score: 1 },
              { label: 'Ramai tapi operasional berantakan', score: 2 },
              { label: 'Siap buka cabang atau delegasi penuh', score: 3 }
            ]
          },
          {
            q: 'Apakah HPP & harga jual sudah dihitung rapi?',
            options: [
              { label: 'Belum', score: 0 },
              { label: 'Perkiraan saja', score: 1 },
              { label: 'Sudah pasti & margin sehat', score: 2 }
            ]
          },
          {
            q: 'Bagaimana pencatatan keuangan saat ini?',
            options: [
              { label: 'Tidak ada', score: 0 },
              { label: 'Campur uang pribadi', score: 1 },
              { label: 'Terpisah tapi manual', score: 2 },
              { label: 'Sudah rutin dievaluasi', score: 3 }
            ]
          },
          {
            q: 'Siapa yang mengerjakan operasional harian?',
            options: [
              { label: 'Sendiri semua', score: 0 },
              { label: 'Dibantu keluarga/part-time', score: 1 },
              { label: 'Ada staf dengan SOP jelas', score: 2 }
            ]
          },
          {
            q: 'Bagaimana kondisi promosi & pelanggan?',
            options: [
              { label: 'Belum ada channel', score: 0 },
              { label: 'Posting tidak rutin', score: 1 },
              { label: 'Pelanggan tetap & review Google aktif', score: 2 }
            ]
          }
        ],

        // Roadmap 4 fase
        completedSteps: [],
        roadmapPhases: [
          {
            id: 1,
            title: 'Validasi & Fondasi',
            focus: 'Fokus: Memastikan produk laku, harga tidak rugi, dan alur pesan rapi.',
            priorities: [
              'Riset pasar untuk memastikan target pembeli dan pesaing lokal jelas.',
              'Hitung HPP dan tetapkan harga jual dengan margin sehat.',
              'Rapikan alur pemesanan dan template respons WhatsApp.'
            ],
            steps: [
              { id: 'p1-bab1', label: 'Bab 1: Riset Pasar', type: 'bab', index: 0 },
              { id: 'p1-bab2', label: 'Bab 2: Needs & Wants', type: 'bab', index: 1 },
              { id: 'p1-checklist7', label: 'Checklist Aksi 7 Hari', type: 'bonus', index: 3 },
              { id: 'p1-hpp', label: 'Kalkulator HPP', type: 'bonus', index: 0 },
              { id: 'p1-wacs', label: 'Prompt WA Customer Service', type: 'bonus', index: 1 }
            ]
          },
          {
            id: 2,
            title: 'Arus Kas & Traksi',
            focus: 'Fokus: Mendatangkan pembeli rutin dan memisahkan uang usaha.',
            priorities: [
              'Pisahkan pencatatan keuangan usaha dari uang pribadi.',
              'Bangun channel promosi rutin dan pesan marketing yang tepat sasaran.',
              'Rapikan profil Google Business serta foto produk untuk menarik pembeli.'
            ],
            steps: [
              { id: 'p2-bab3', label: 'Bab 3: Keunggulan Kompetitif', type: 'bab', index: 2 },
              { id: 'p2-bab4', label: 'Bab 4: Marketing', type: 'bab', index: 3 },
              { id: 'p2-keuangan', label: 'Pencatatan Keuangan', type: 'premium', index: 7 },
              { id: 'p2-gbp', label: 'Audit Google Business Profile', type: 'premium', index: 0 },
              { id: 'p2-content', label: 'Content Plan 30 Hari', type: 'premium', index: 3 },
              { id: 'p2-foto', label: 'Foto Produk Profesional', type: 'premium', index: 1 }
            ]
          },
          {
            id: 3,
            title: 'Sistemisasi & Delegasi',
            focus: 'Fokus: Bisnis mulai jalan tanpa harus semua dikerjakan pemilik.',
            priorities: [
              'Buat alur customer experience dan follow-up pelanggan yang konsisten.',
              'Jalankan promosi WhatsApp dan jadwal konten media sosial rutin.',
              'Dokumentasikan SOP harian agar operasional tidak bergantung pada pemilik.'
            ],
            steps: [
              { id: 'p3-bab5', label: 'Bab 5: Customer Experience', type: 'bab', index: 4 },
              { id: 'p3-wamarketing', label: 'Prompt WA Marketing', type: 'bonus', index: 2 },
              { id: 'p3-growth', label: 'Growth Medsos 30 Hari', type: 'premium', index: 4 },
              { id: 'p3-sop', label: 'Generator SOP Harian & Evaluasi Mingguan', type: 'coming', desc: 'Segera hadir' }
            ]
          },
          {
            id: 4,
            title: 'Scale-Up & Mandiri',
            focus: 'Fokus: Melipatgandakan omzet, retensi, dan ekspansi.',
            priorities: [
              'Rencanakan launching produk baru dengan target dan timeline jelas.',
              'Standarkan desain brand dan material promosi.',
              'Siapkan target omzet harian dan pembagian KPI tim.'
            ],
            steps: [
              { id: 'p4-event', label: 'Event Launching Produk', type: 'premium', index: 2 },
              { id: 'p4-canva', label: 'Template Desain Canva', type: 'premium', index: 8 },
              { id: 'p4-bep', label: 'Kalkulator BEP & Target Omzet Harian', type: 'coming', desc: 'Segera hadir' },
              { id: 'p4-jobdesc', label: 'Jobdesc & KPI Tim', type: 'coming', desc: 'Segera hadir' }
            ]
          }
        ],

        // Akun member, pembayaran, afiliasi
        authModalTab: 'member',
        authMode: 'login',
        memberSubTab: 'summary',
        loginForm: { email: '', password: '' },
        registerForm: { name: '', email: '', password: '' },
        memberUser: null,
        authLoading: false,
        authError: '',
        authNotice: '',
        licenseError: '',
        licenseNotice: '',
        pendingTarget: null,
        emailVerifiedToast: false,
        pendingUrlVerified: false,
        pendingUrlVerifyError: false,
        showResetModal: false,
        resetMode: 'request',
        resetEmail: '',
        resetToken: '',
        resetPassword: '',
        resetPasswordConfirm: '',
        resetLoading: false,
        resetError: '',
        resetNotice: '',
        stateLoading: false,
        stateError: '',
        profileSaving: false,
        profileError: '',
        aiProviders: [{ id: 'gemini', label: 'Gemini', model: '', configured: false }],
        showAiKeyModal: false,
        aiKeyInput: '',
        aiKeySaving: false,
        aiKeyError: '',
        aiKeyNotice: '',
        aiProvider: 'gemini',
        aiOutputs: {},
        aiErrors: {},
        aiLoadingKey: null,
        copiedAiKey: null,
        aiOutputsBab: {
          bab1: { text: '', savedAt: null },
          bab2: { text: '', savedAt: null },
          bab3: { text: '', savedAt: null },
          bab4: { text: '', savedAt: null },
          bab5: { text: '', savedAt: null }
        },
        copiedArchivedKey: null,
        affiliateRef: '',
        copiedAffiliate: false,
        affiliateStats: { clicks: 0, signups: 0, premiumReferrals: 0, commission: 0 },
        paymentConfigured: false,
        paymentProvider: 'lynk',
        paymentProviderLabel: 'Lynk.id',
        paymentEnvironment: 'production',
        paymentMethods: [],
        paymentMethodsLoading: false,
        paymentMethodsError: '',
        paymentPhoneRequired: false,
        paymentPhone: '',
        selectedPaymentMethod: '',
        premiumPrice: 59000,
        activePayment: null,
        paymentQrDataUrl: '',
        paymentLoading: false,
        paymentError: '',
        paymentNotice: '',
        paymentWarning: '',
        paymentSuccess: false,
        paymentStatusLoading: false,
        paymentPollTimer: null,

        initApp() {
          if (window.AuthConfig) {
            this.affiliateRef = window.AuthConfig.captureAffiliateRef();
            const auth = window.AuthConfig.checkAuthStatus();
            if (auth.authenticated) {
              this.memberUser = auth.user;
              this.isPremium = auth.user.plan === 'premium';
            }
            window.AuthConfig.trackRefIfNeeded();
          }
          if (localStorage.getItem('umkm_onboarded') === 'true') {
            this.caraPakaiOpen = false;
          }
          this.loadBusinessProfile();
          this.loadDiagnosis();
          this.loadRoadmapProgress();
          this.loadAccounting();
          this.loadAiOutputsBab();
          this.loadBlogContent();
          this.applyBusinessProfile();
          this.syncLoginFlags();
          this.handleUrlParams();
          this.bootstrapAccount();
        },

        syncLoginFlags() {
          this.isLoggedIn = !!this.memberUser;
          this.hasRegisteredProfile = this.isLoggedIn || Object.keys(this.businessProfile).some(key => String(this.businessProfile[key] || '').trim() !== '');
        },

        isHomeGroup() {
          return ['home', 'dashboard', 'prompts', 'bonus', 'roadmap', 'premium'].includes(this.activeTab);
        },

        async loadBlogContent() {
          if (!window.AuthConfig || typeof window.AuthConfig.fetchBlogContent !== 'function') return;
          try {
            const data = await window.AuthConfig.fetchBlogContent();
            if (data && Array.isArray(data.posts) && data.posts.length) {
              this.blogPosts = data.posts;
              if (this.blogSelectedPost) {
                const refreshed = this.blogPosts.find(post => post.slug === this.blogSelectedPost.slug);
                if (refreshed) this.blogSelectedPost = refreshed;
              }
            }
            if (data && data.ads && typeof data.ads === 'object') {
              this.blogAds = data.ads;
            }
          } catch (e) {}
        },

        blogAd(slotKey) {
          const ad = this.blogAds && this.blogAds[slotKey] ? this.blogAds[slotKey] : null;
          return ad || { key: slotKey, label: '', description: '', imageUrl: '', linkUrl: '', htmlCode: '', enabled: false };
        },

        blogAdHasCreative(slotKey) {
          const ad = this.blogAd(slotKey);
          return !!(ad.enabled && (String(ad.htmlCode || '').trim() !== '' || String(ad.imageUrl || '').trim() !== '' || String(ad.linkUrl || '').trim() !== ''));
        },

        blogAdHtml(slotKey) {
          const ad = this.blogAd(slotKey);
          if (!ad.enabled) return '';
          const htmlCode = String(ad.htmlCode || '').trim();
          if (htmlCode !== '') return htmlCode;
          const imageUrl = String(ad.imageUrl || '').trim();
          const linkUrl = String(ad.linkUrl || '').trim();
          const label = String(ad.label || '').trim();
          if (!imageUrl && !linkUrl) return '';
          const inner = imageUrl
            ? `<img src="${this.escapeAttr(imageUrl)}" alt="${this.escapeAttr(label || 'Iklan')}" class="mx-auto max-h-40 w-auto rounded-lg">`
            : `<span class="text-sm font-bold text-indigo-700">${this.escapeHtml(label || 'Kunjungi sponsor')}</span>`;
          if (linkUrl) {
            return `<a href="${this.escapeAttr(linkUrl)}" target="_blank" rel="noopener sponsored" class="inline-block hover:opacity-90 transition">${inner}</a>`;
          }
          return inner;
        },

        escapeHtml(value) {
          return String(value || '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
        },

        escapeAttr(value) {
          return this.escapeHtml(value);
        },

        filteredBlogPosts() {
          if (this.blogFilter === 'all') return this.blogPosts;
          return this.blogPosts.filter(post => post.type === this.blogFilter);
        },

        openBlogPost(post) {
          this.blogSelectedPost = post;
          this.blogView = 'detail';
          window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        backToBlog() {
          this.blogView = 'index';
          this.blogSelectedPost = null;
          window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        async submitBlogLead() {
          this.blogLeadMessage = '';
          this.blogLeadError = '';
          const email = String(this.blogLeadEmail || '').trim().toLowerCase();
          if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            this.blogLeadError = 'Masukkan alamat email yang valid.';
            return;
          }
          if (!window.AuthConfig || typeof window.AuthConfig.submitBlogLead !== 'function') {
            this.blogLeadError = 'Layanan lead belum tersedia.';
            return;
          }
          try {
            await window.AuthConfig.submitBlogLead(email, 'blog_lead_magnet');
            this.blogLeadEmail = '';
            this.blogLeadMessage = 'Terima kasih! Email kamu sudah tersimpan. Checklist aksi 7 hari akan dikirim ke email tersebut.';
            this.trackEvent('blog_lead_submitted', {});
          } catch (err) {
            this.blogLeadError = err.message || 'Gagal menyimpan email. Coba lagi beberapa saat.';
          }
        },

        handleUrlParams() {
          try {
            const params = new URLSearchParams(window.location.search);
            this.pendingUrlVerified = params.get('verified') === '1';
            this.pendingUrlVerifyError = params.get('verify_error') === '1';
            const resetToken = (params.get('reset_password') || '').trim();
            if (resetToken) {
              this.resetMode = 'set';
              this.resetToken = resetToken;
              this.resetEmail = '';
              this.resetPassword = '';
              this.resetPasswordConfirm = '';
              this.resetError = '';
              this.resetNotice = '';
              this.showResetModal = true;
            }
            if (params.has('verified') || params.has('verify_error') || params.has('reset_password')) {
              params.delete('verified');
              params.delete('verify_error');
              params.delete('reset_password');
              const query = params.toString();
              window.history.replaceState({}, document.title, window.location.pathname + (query ? '?' + query : '') + window.location.hash);
            }
          } catch (e) {}
        },

        isEmailVerified() {
          return !!(this.memberUser && this.memberUser.emailVerified);
        },

        showEmailVerifiedToast() {
          this.emailVerifiedToast = true;
          setTimeout(() => { this.emailVerifiedToast = false; }, 4500);
        },

        handlePendingUrlNotices(authenticated) {
          const verifiedFlag = this.pendingUrlVerified;
          const errorFlag = this.pendingUrlVerifyError;
          this.pendingUrlVerified = false;
          this.pendingUrlVerifyError = false;

          if (verifiedFlag) {
            if (authenticated && this.isEmailVerified()) {
              this.showEmailVerifiedToast();
              this.routePendingTarget();
            } else {
              this.openAuthModal('member', 'login', 'Email berhasil diverifikasi. Silakan masuk.');
            }
            return;
          }
          if (errorFlag) {
            this.openAuthModal('member', authenticated ? null : 'login', 'Link verifikasi tidak valid atau sudah kedaluwarsa.');
            return;
          }
          if (authenticated && this.isEmailVerified() && this.readStoredPendingTarget()) {
            this.routePendingTarget();
          }
        },

        async bootstrapAccount() {
          if (!window.AuthConfig) return false;
          const hadCachedUser = !!this.memberUser;
          this.stateLoading = true;
          this.stateError = '';
          try {
            const me = await window.AuthConfig.fetchMe();
            this.applyAiProviders(me.aiProviders || []);
            if (!me.authenticated || !me.user) {
              if (hadCachedUser) {
                this.clearLocalUserData();
              }
              this.memberUser = null;
              this.isPremium = false;
              this.syncLoginFlags();
              this.handlePendingUrlNotices(false);
              return false;
            }
            this.memberUser = me.user;
            this.isPremium = me.user.plan === 'premium';
            await this.loadServerState();
            this.syncLoginFlags();
            this.handlePendingUrlNotices(true);
            return true;
          } catch (err) {
            this.stateError = err.message || 'Gagal memuat data akun.';
            return false;
          } finally {
            this.stateLoading = false;
          }
        },

        applyAiProviders(providers) {
          if (!Array.isArray(providers) || !providers.length) return;
          this.aiProviders = providers;
          if (!providers.some(provider => provider.id === this.aiProvider)) {
            this.aiProvider = providers[0].id;
          }
        },

        async loadServerState() {
          if (!window.AuthConfig) return;
          const state = await window.AuthConfig.fetchState();
          if (state.profile) {
            const serverHasProfile = Object.keys(state.profile).some(key => String(state.profile[key] || '').trim() !== '');
            if (serverHasProfile) {
              this.businessProfile = Object.assign({}, this.businessProfile, state.profile);
              window.AuthConfig.cacheProfile(this.businessProfile);
            }
          }
          if (state.diagnosis && state.diagnosis.phase) {
            this.diagnosisResult = state.diagnosis;
            this.currentPhase = state.diagnosis.phase;
            this.diagnosisAnswers = this.diagnosisQuestions.map((question, i) => {
              const answer = state.diagnosis.answers ? state.diagnosis.answers[i] : null;
              return answer !== undefined && answer !== null ? answer : null;
            });
            window.AuthConfig.cacheDiagnosis(state.diagnosis);
          }
          if (Array.isArray(state.completedSteps) && (state.completedSteps.length > 0 || this.completedSteps.length === 0)) {
            this.completedSteps = state.completedSteps;
            window.AuthConfig.cacheProgress(state.completedSteps);
          }
          if (state.affiliate) {
            this.affiliateStats = {
              clicks: state.affiliate.clicks || 0,
              signups: state.affiliate.signups || 0,
              premiumReferrals: state.affiliate.premiumReferrals || 0,
              commission: state.affiliate.commission || 0
            };
          }
          this.applyBusinessProfile(true);
          this.syncLoginFlags();
        },

        async syncGuestDataToServer() {
          if (!window.AuthConfig || !this.memberUser) return;
          const state = await window.AuthConfig.fetchState();
          const serverProfile = state.profile || {};
          const serverProfileEmpty = Object.keys(serverProfile).every(key => String(serverProfile[key] || '').trim() === '');
          const localProfileHasData = Object.keys(this.businessProfile).some(key => String(this.businessProfile[key] || '').trim() !== '');
          if (serverProfileEmpty && localProfileHasData) {
            await window.AuthConfig.saveProfile(this.businessProfile);
          }
          if (!state.diagnosis && this.diagnosisResult && Array.isArray(this.diagnosisResult.answers)) {
            await window.AuthConfig.saveDiagnosis(this.diagnosisResult);
          }
          if ((!Array.isArray(state.completedSteps) || state.completedSteps.length === 0) && this.completedSteps.length > 0) {
            await window.AuthConfig.saveProgress(this.completedSteps);
          }
        },

        async loadAccountAfterAuth() {
          if (!window.AuthConfig) return;
          const me = await window.AuthConfig.fetchMe();
          this.applyAiProviders(me.aiProviders || []);
          if (me.user) {
            this.memberUser = me.user;
            this.isPremium = me.user.plan === 'premium';
          }
          this.syncLoginFlags();
          this.loadAiOutputsBab();
          await this.loadServerState();
        },

        async afterAuthSuccess(notice) {
          try {
            await this.syncGuestDataToServer();
          } catch (err) {}
          try {
            await this.loadAccountAfterAuth();
          } catch (err) {
            this.stateError = err.message || 'Gagal memuat data akun.';
          }
          this.authError = '';
          this.authModalTab = 'member';
          this.memberSubTab = 'summary';
          if (this.isEmailVerified()) {
            this.authNotice = '';
            this.showUnlockModal = false;
            this.routePendingTarget();
          } else {
            this.authNotice = notice || 'Verifikasi email kamu dulu untuk membuka fitur. Cek inbox atau kirim ulang email verifikasi.';
            this.showUnlockModal = true;
          }
          this.trackEvent('member_auth_success', { plan: this.isPremium ? 'premium' : 'free', verified: this.isEmailVerified() });
        },

        rememberPendingTarget(target) {
          this.pendingTarget = target;
          try {
            localStorage.setItem('umkm_pending_target', JSON.stringify(target));
          } catch (e) {}
        },

        readStoredPendingTarget() {
          if (this.pendingTarget) {
            return this.pendingTarget;
          }
          try {
            const raw = localStorage.getItem('umkm_pending_target');
            return raw ? JSON.parse(raw) : null;
          } catch (e) {
            return null;
          }
        },

        clearStoredPendingTarget() {
          this.pendingTarget = null;
          try {
            localStorage.removeItem('umkm_pending_target');
          } catch (e) {}
        },

        routePendingTarget() {
          const target = this.readStoredPendingTarget();
          this.clearStoredPendingTarget();
          if (!target) return;
          if (target.tab === 'prompts') {
            this.activeTab = 'prompts';
            if (target.bab !== undefined) this.activeBab = target.bab;
            this.copiedPromptIdx = null;
            window.scrollTo({ top: 0, behavior: 'smooth' });
          } else if (target.tab === 'bonus') {
            this.activeTab = 'bonus';
            if (target.card !== undefined) this.scrollToCard('bonus-card-' + target.card);
          } else if (target.tab === 'premium') {
            this.activeTab = 'premium';
            if (target.card !== undefined) this.scrollToCard('premium-card-' + target.card);
          } else {
            this.activeTab = target.tab;
          }
        },

        clearAllPromptFields() {
          const items = [];
          this.daftarBab.forEach(bab => bab.prompts.forEach(prompt => items.push(prompt)));
          this.bonusList.forEach(item => items.push(item));
          this.premiumList.forEach(item => items.push(item));
          items.forEach(item => {
            if (item.fields) {
              Object.keys(item.fields).forEach(key => {
                item.fields[key].value = '';
                delete item.fields[key].__autoValue;
              });
            }
            if (item.result !== undefined) {
              item.result = null;
            }
          });
        },

        clearLocalUserData() {
          if (window.AuthConfig) window.AuthConfig.clearUserDataCache();
          this.businessProfile = {
            namaBisnis: '',
            jenisUsaha: '',
            produkUtama: '',
            lokasi: '',
            targetPembeli: '',
            hargaJual: '',
            keunggulan: '',
            toneKomunikasi: '',
            channel: ''
          };
          this.diagnosisResult = null;
          this.currentPhase = null;
          this.diagnosisAnswers = this.diagnosisQuestions.map(() => null);
          this.completedSteps = [];
          this.affiliateStats = { clicks: 0, signups: 0, premiumReferrals: 0, commission: 0 };
          this.aiOutputs = {};
          this.aiErrors = {};
          this.aiOutputsBab = {
            bab1: { text: '', savedAt: null },
            bab2: { text: '', savedAt: null },
            bab3: { text: '', savedAt: null },
            bab4: { text: '', savedAt: null },
            bab5: { text: '', savedAt: null }
          };
          this.copiedArchivedKey = null;
          this.showAiKeyModal = false;
          this.aiKeyInput = '';
          this.aiKeySaving = false;
          this.aiKeyError = '';
          this.aiKeyNotice = '';
          this.stopPaymentPolling();
          this.paymentMethods = [];
          this.paymentMethodsError = '';
          this.paymentMethodsLoading = false;
          this.paymentPhoneRequired = false;
          this.paymentPhone = '';
          this.selectedPaymentMethod = '';
          this.activePayment = null;
          this.paymentQrDataUrl = '';
          this.paymentLoading = false;
          this.paymentError = '';
          this.paymentNotice = '';
          this.paymentWarning = '';
          this.paymentSuccess = false;
          this.paymentStatusLoading = false;
          this.promptSubTab = 'generator';
          this.clearAllPromptFields();
        },

        loadBusinessProfile() {
          try {
            const saved = JSON.parse(localStorage.getItem('umkm_business_profile') || 'null');
            if (saved) {
              this.businessProfile = Object.assign({}, this.businessProfile, saved);
            }
          } catch (e) {}
        },

        loadDiagnosis() {
          try {
            const saved = JSON.parse(localStorage.getItem('umkm_diagnosis') || 'null');
            if (saved && saved.phase) {
              this.diagnosisResult = saved;
              this.currentPhase = saved.phase;
              this.diagnosisAnswers = this.diagnosisQuestions.map((q, i) => (saved.answers && saved.answers[i] !== undefined ? saved.answers[i] : null));
            }
          } catch (e) {}
        },

        loadRoadmapProgress() {
          try {
            const saved = JSON.parse(localStorage.getItem('umkm_roadmap_progress') || '[]');
            if (Array.isArray(saved)) {
              this.completedSteps = saved;
            }
          } catch (e) {}
        },

        matchProfileOption(options, value) {
          const list = Array.isArray(options) ? options : [];
          const source = String(value || '').trim().toLowerCase();
          if (!source || !list.length) return '';
          for (const option of list) {
            if (String(option).toLowerCase().trim() === source) return option;
          }
          const tokens = source.split(/[,/|&]+|\s+dan\s+|\s+atau\s+/).map(part => part.trim()).filter(Boolean);
          const candidates = tokens.concat(source.split(/\s+/).filter(word => word.length >= 3 && word !== 'dan' && word !== 'atau'));
          for (const token of candidates) {
            for (const option of list) {
              const normalized = String(option).toLowerCase();
              if (normalized.includes(token) || token.includes(normalized)) return option;
            }
          }
          return '';
        },

        applyBusinessProfile(force) {
          const sources = {
            namaBisnis: this.businessProfile.namaBisnis,
            jenisUsaha: this.businessProfile.jenisUsaha,
            lokasi: this.businessProfile.lokasi,
            targetPembeli: this.businessProfile.targetPembeli,
            produkUtama: this.businessProfile.produkUtama,
            hargaJual: this.businessProfile.hargaJual,
            keunggulan: this.businessProfile.keunggulan,
            toneKomunikasi: this.businessProfile.toneKomunikasi,
            channel: this.businessProfile.channel
          };
          const items = [];
          this.daftarBab.forEach(bab => bab.prompts.forEach(prompt => items.push(prompt)));
          this.bonusList.forEach(item => items.push(item));
          this.premiumList.forEach(item => items.push(item));

          let filled = 0;
          items.forEach(item => {
            if (!item.fields) return;
            Object.keys(item.fields).forEach(fKey => {
              const field = item.fields[fKey];
              const mappedKey = Object.keys(this.profileFieldMap).find(pKey => this.profileFieldMap[pKey].includes(fKey));
              if (!mappedKey) return;
              const currentValue = String(field.value || '');
              const isEmpty = currentValue.trim() === '';
              const isManualEdit = currentValue.trim() !== '' && field.__autoValue !== undefined && currentValue !== field.__autoValue;
              const canForceUpdate = !!force && !isManualEdit && field.__autoValue !== undefined && currentValue === field.__autoValue;
              if (!isEmpty && !canForceUpdate) return;
              const sourceValue = String(sources[mappedKey] || '').trim();

              if (field.options) {
                const matchedOption = sourceValue !== '' ? this.matchProfileOption(field.options, sourceValue) : '';
                if (matchedOption !== '') {
                  if (currentValue !== matchedOption || field.__autoValue !== matchedOption) {
                    field.value = matchedOption;
                    field.__autoValue = matchedOption;
                    filled++;
                  }
                } else if (canForceUpdate) {
                  field.value = '';
                  delete field.__autoValue;
                  filled++;
                }
                return;
              }

              if (sourceValue !== '') {
                field.value = sourceValue;
                field.__autoValue = sourceValue;
                filled++;
              } else if (canForceUpdate) {
                field.value = '';
                delete field.__autoValue;
                filled++;
              }
            });
          });
          return filled;
        },

        loadAiOutputsBab() {
          const normalized = {};
          let parsed = null;
          try {
            parsed = JSON.parse(localStorage.getItem('ai_outputs_bab') || 'null');
          } catch (e) {
            parsed = null;
          }
          for (let i = 0; i < this.daftarBab.length; i++) {
            const key = 'bab' + (i + 1);
            const entry = parsed && parsed[key] ? parsed[key] : null;
            if (typeof entry === 'string') {
              normalized[key] = { text: entry, savedAt: null };
            } else {
              normalized[key] = {
                text: entry && typeof entry.text === 'string' ? entry.text : '',
                savedAt: entry && entry.savedAt ? String(entry.savedAt) : null
              };
            }
          }
          this.aiOutputsBab = normalized;
        },

        isAiOutputSaved(key) {
          const entry = this.aiOutputsBab[key];
          return !!(entry && String(entry.text || '').trim() !== '' && entry.savedAt);
        },

        aiOutputSavedAt(key) {
          const entry = this.aiOutputsBab[key];
          if (!entry || !entry.savedAt) return '';
          const d = new Date(entry.savedAt);
          if (isNaN(d.getTime())) return String(entry.savedAt);
          try {
            return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
          } catch (e) {
            return String(entry.savedAt);
          }
        },

        saveAiOutput(key) {
          const entry = this.aiOutputsBab[key] || { text: '', savedAt: null };
          const text = String(entry.text || '');
          if (text.trim() === '') {
            alert('Paste output AI terlebih dahulu sebelum menyimpan.');
            return;
          }
          this.aiOutputsBab = Object.assign({}, this.aiOutputsBab, {
            [key]: { text: text, savedAt: new Date().toISOString() }
          });
          try {
            localStorage.setItem('ai_outputs_bab', JSON.stringify(this.aiOutputsBab));
          } catch (e) {}
          this.trackEvent('ai_output_saved', { bab: key });
        },

        clearAiOutput(key) {
          this.aiOutputsBab = Object.assign({}, this.aiOutputsBab, {
            [key]: { text: '', savedAt: null }
          });
          try {
            localStorage.setItem('ai_outputs_bab', JSON.stringify(this.aiOutputsBab));
          } catch (e) {}
          if (this.copiedArchivedKey === key) {
            this.copiedArchivedKey = null;
          }
        },

        copyArchivedOutput(key) {
          const entry = this.aiOutputsBab[key];
          if (!entry || !entry.text) return;
          const onCopied = () => {
            this.copiedArchivedKey = key;
            setTimeout(() => {
              if (this.copiedArchivedKey === key) this.copiedArchivedKey = null;
            }, 2000);
          };
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(entry.text).then(onCopied).catch(() => this.fallbackCopy(entry.text, onCopied));
          } else {
            this.fallbackCopy(entry.text, onCopied);
          }
        },

        dashboardReadiness() {
          return this.overallProgress();
        },

        dashboardStatusLabel() {
          const score = this.dashboardReadiness();
          if (score >= 70) return 'TERARAH';
          if (score >= 35) return 'BERKEMBANG';
          return 'MULAI';
        },

        dashboardRingDash() {
          return (2 * Math.PI * 46).toFixed(2);
        },

        dashboardRingOffset() {
          return (2 * Math.PI * 46 * (1 - this.dashboardReadiness() / 100)).toFixed(2);
        },

        dashboardCompletedCount() {
          return this.completedActionableCount();
        },

        dashboardRemainingCount() {
          return Math.max(0, this.totalActionableCount() - this.completedActionableCount());
        },

        phaseStepDone(phase) {
          return this.phaseActionableSteps(phase).filter(step => this.isStepDone(step.id)).length;
        },

        phaseStepTotal(phase) {
          return this.phaseActionableSteps(phase).length;
        },

        currentPhaseDoneCount() {
          const info = this.currentPhaseInfo();
          return info ? this.phaseStepDone(info) : 0;
        },

        currentPhaseTotalCount() {
          const info = this.currentPhaseInfo();
          return info ? this.phaseStepTotal(info) : 0;
        },

        currentPhasePercent() {
          const info = this.currentPhaseInfo();
          return info ? this.phaseProgress(info) : 0;
        },

        dashboardCurrentPhaseInfo() {
          const phases = this.roadmapPhases || [];
          for (const phase of phases) {
            const steps = this.phaseActionableSteps(phase);
            if (steps.some(step => !this.isStepDone(step.id))) return phase;
          }
          return phases[phases.length - 1] || null;
        },

        dashboardCurrentPhaseId() {
          const info = this.dashboardCurrentPhaseInfo();
          return info ? info.id : null;
        },

        dashboardCurrentPhaseDoneCount() {
          const info = this.dashboardCurrentPhaseInfo();
          return info ? this.phaseStepDone(info) : 0;
        },

        dashboardCurrentPhaseTotalCount() {
          const info = this.dashboardCurrentPhaseInfo();
          return info ? this.phaseStepTotal(info) : 0;
        },

        dashboardCurrentPhasePercent() {
          const info = this.dashboardCurrentPhaseInfo();
          return info ? this.phaseProgress(info) : 0;
        },

        findRoadmapStep(stepId) {
          for (const phase of this.roadmapPhases) {
            for (const step of phase.steps) {
              if (step.id === stepId) {
                return { step: step, phase: phase };
              }
            }
          }
          return null;
        },

        completedRoadmapItems() {
          const items = [];
          this.completedSteps.forEach(stepId => {
            const found = this.findRoadmapStep(stepId);
            if (found) items.push(found);
          });
          return items.slice(-2).reverse();
        },

        nextRoadmapItems() {
          const items = [];
          const completedSet = new Set(this.completedSteps);
          for (const phase of this.roadmapPhases) {
            for (const step of phase.steps) {
              if (step.type === 'coming' || completedSet.has(step.id)) continue;
              items.push({ step: step, phase: phase });
              if (items.length >= 2) return items;
            }
          }
          return items;
        },

        async saveDashboardProfile() {
          if (this.profileSaving) return;
          this.profileSaving = true;
          this.profileError = '';
          const profileKeys = ['namaBisnis', 'jenisUsaha', 'produkUtama', 'lokasi', 'targetPembeli', 'hargaJual', 'keunggulan', 'toneKomunikasi', 'channel'];
          const cleaned = {};
          profileKeys.forEach(key => { cleaned[key] = String(this.businessProfile[key] || '').trim(); });
          this.businessProfile = Object.assign({}, this.businessProfile, cleaned);
          try {
            if (this.memberUser && window.AuthConfig) {
              const saved = await window.AuthConfig.saveProfile(this.businessProfile);
              if (saved) {
                this.businessProfile = Object.assign({}, this.businessProfile, saved);
              }
            } else if (window.AuthConfig) {
              window.AuthConfig.cacheProfile(this.businessProfile);
            } else {
              localStorage.setItem('umkm_business_profile', JSON.stringify(this.businessProfile));
            }
            this.syncLoginFlags();
            const filled = this.applyBusinessProfile(true);
            this.profileSavedToast = true;
            setTimeout(() => { this.profileSavedToast = false; }, 3000);
            this.trackEvent('business_profile_saved', { filled_fields: filled, source: 'dashboard' });
          } catch (err) {
            this.profileError = err.message || 'Gagal menyimpan profil ke server.';
          } finally {
            this.profileSaving = false;
          }
        },

        openProfileModal() {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar dulu untuk mengisi dan menyimpan Profil Bisnis.');
            return;
          }
          this.profileError = '';
          this.showProfileModal = true;
        },

        async saveBusinessProfile() {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar dulu untuk menyimpan Profil Bisnis.');
            return;
          }
          if (this.profileSaving) return;
          this.profileSaving = true;
          this.profileError = '';
          try {
            const saved = await window.AuthConfig.saveProfile(this.businessProfile);
            if (saved) {
              this.businessProfile = Object.assign({}, this.businessProfile, saved);
            }
            this.syncLoginFlags();
            const filled = this.applyBusinessProfile(true);
            this.showProfileModal = false;
            this.profileSavedToast = true;
            setTimeout(() => { this.profileSavedToast = false; }, 3000);
            this.trackEvent('business_profile_saved', { filled_fields: filled });
          } catch (err) {
            this.profileError = err.message || 'Gagal menyimpan profil ke server.';
          } finally {
            this.profileSaving = false;
          }
        },

        openDiagnosisModal() {
          this.showDiagnosisModal = true;
          if (this.diagnosisResult && this.diagnosisResult.phase) {
            this.diagnosisStep = this.diagnosisQuestions.length;
            this.diagnosisAnswers = this.diagnosisQuestions.map((q, i) => (this.diagnosisResult.answers && this.diagnosisResult.answers[i] !== undefined ? this.diagnosisResult.answers[i] : null));
          } else {
            this.startDiagnosis();
          }
        },

        startDiagnosis() {
          this.diagnosisAnswers = this.diagnosisQuestions.map(() => null);
          this.diagnosisStep = 0;
          this.showDiagnosisModal = true;
        },

        async resetAndStartDiagnosis() {
          this.diagnosisResult = null;
          this.currentPhase = null;
          this.diagnosisAnswers = this.diagnosisQuestions.map(() => null);
          this.diagnosisStep = 0;
          this.completedSteps = [];
          try {
            localStorage.removeItem('umkm_diagnosis');
            localStorage.removeItem('umkm_roadmap_progress');
          } catch (e) {}
          if (this.memberUser && window.AuthConfig) {
            const requests = [];
            if (typeof window.AuthConfig.resetDiagnosis === 'function') requests.push(window.AuthConfig.resetDiagnosis());
            if (typeof window.AuthConfig.saveProgress === 'function') requests.push(window.AuthConfig.saveProgress([]));
            try {
              await Promise.all(requests);
            } catch (err) {
              this.stateError = err.message || 'Gagal mereset data fase di server.';
            }
          }
          this.showDiagnosisModal = true;
          this.trackEvent('diagnosis_restarted', {});
        },

        handleDiagnosisAction() {
          if (this.currentPhase) {
            this.resetAndStartDiagnosis();
          } else {
            this.openDiagnosisModal();
          }
        },

        nextDiagnosisStep() {
          if (this.diagnosisAnswers[this.diagnosisStep] === null) return;
          if (this.diagnosisStep < this.diagnosisQuestions.length - 1) {
            this.diagnosisStep++;
          } else {
            this.finishDiagnosis();
          }
        },

        finishDiagnosis() {
          if (this.diagnosisAnswers.some(answer => answer === null)) return;
          let score = 0;
          this.diagnosisQuestions.forEach((question, i) => {
            const answer = this.diagnosisAnswers[i];
            if (answer !== null && question.options[answer]) {
              score += question.options[answer].score;
            }
          });

          let phase = 1;
          if (score >= 10) phase = 4;
          else if (score >= 7) phase = 3;
          else if (score >= 4) phase = 2;

          this.diagnosisResult = {
            score: score,
            phase: phase,
            answers: this.diagnosisAnswers.slice(),
            completedAt: new Date().toISOString()
          };
          this.currentPhase = phase;
          localStorage.setItem('umkm_diagnosis', JSON.stringify(this.diagnosisResult));
          this.diagnosisStep = this.diagnosisQuestions.length;
          if (this.memberUser && window.AuthConfig) {
            window.AuthConfig.saveDiagnosis(this.diagnosisResult)
              .catch(err => {
                this.stateError = err.message || 'Gagal menyimpan diagnosis ke server.';
              });
          }
          this.trackEvent('diagnosis_completed', { phase: phase, score: score });
        },

        currentPhaseInfo() {
          return this.roadmapPhases.find(phase => phase.id === this.currentPhase) || null;
        },

        currentPhaseTitle() {
          const info = this.currentPhaseInfo();
          return info ? info.title : '';
        },

        currentPhasePriorities() {
          const info = this.currentPhaseInfo();
          return info ? info.priorities : [];
        },

        isStepDone(stepId) {
          return this.completedSteps.includes(stepId);
        },

        toggleStep(step) {
          if (step.type === 'coming') return;
          const idx = this.completedSteps.indexOf(step.id);
          if (idx > -1) {
            this.completedSteps.splice(idx, 1);
          } else {
            this.completedSteps.push(step.id);
          }
          localStorage.setItem('umkm_roadmap_progress', JSON.stringify(this.completedSteps));
          if (this.memberUser) {
            this.queueProgressSave();
          }
          this.trackEvent('roadmap_step_toggled', { step: step.id, completed: idx === -1 });
        },

        queueProgressSave() {
          if (!this.memberUser || !window.AuthConfig) return;
          if (this._progressSaveTimer) clearTimeout(this._progressSaveTimer);
          this._progressSaveTimer = setTimeout(() => {
            if (!this.memberUser || !window.AuthConfig) return;
            const snapshot = this.completedSteps.slice();
            window.AuthConfig.saveProgress(snapshot).catch(err => {
              this.stateError = err.message || 'Gagal menyimpan progress ke server.';
            });
          }, 250);
        },

        phaseActionableSteps(phase) {
          return phase.steps.filter(step => step.type !== 'coming');
        },

        phaseProgress(phase) {
          const steps = this.phaseActionableSteps(phase);
          if (!steps.length) return 0;
          const done = steps.filter(step => this.isStepDone(step.id)).length;
          return Math.round((done / steps.length) * 100);
        },

        allActionableSteps() {
          return this.roadmapPhases.reduce((all, phase) => all.concat(this.phaseActionableSteps(phase)), []);
        },

        overallProgress() {
          const steps = this.allActionableSteps();
          if (!steps.length) return 0;
          const done = steps.filter(step => this.isStepDone(step.id)).length;
          return Math.round((done / steps.length) * 100);
        },

        totalActionableCount() {
          return this.allActionableSteps().length;
        },

        completedActionableCount() {
          return this.allActionableSteps().filter(step => this.isStepDone(step.id)).length;
        },

        openRoadmapStep(step) {
          if (step.type === 'coming') return;
          if (!this.memberUser || !this.isEmailVerified()) {
            const target = { tab: step.type === 'bab' ? 'prompts' : step.type };
            if (step.type === 'bab') {
              target.bab = step.index;
            } else {
              target.card = step.index;
            }
            this.rememberPendingTarget(target);
            if (!this.memberUser) {
              this.openAuthModal('member', 'register', 'Daftar dulu untuk membuka materi ini.');
            } else {
              this.openAuthModal('member', null, 'Verifikasi email dulu untuk membuka materi ini.');
            }
            return;
          }
          this.copiedPromptIdx = null;
          if (step.type === 'bab') {
            this.activeTab = 'prompts';
            this.activeBab = step.index;
            window.scrollTo({ top: 0, behavior: 'smooth' });
          } else if (step.type === 'bonus') {
            this.activeTab = 'bonus';
            this.scrollToCard('bonus-card-' + step.index);
          } else if (step.type === 'premium') {
            this.activeTab = 'premium';
            this.scrollToCard('premium-card-' + step.index);
          }
        },

        scrollToCard(elementId) {
          this.$nextTick(() => {
            const el = document.getElementById(elementId);
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
          });
        },

        openAuthModal(tab, mode, notice) {
          this.authModalTab = tab || 'member';
          if (mode) {
            this.authMode = mode;
          }
          this.authError = '';
          this.authNotice = notice || '';
          this.licenseError = '';
          this.licenseNotice = '';
          this.showUnlockModal = true;
          if (this.authModalTab === 'payment') {
            this.ensurePaymentReady();
          }
        },

        openRoadmapRegister() {
          this.rememberPendingTarget({ tab: 'roadmap' });
          this.openAuthModal('member', 'register', 'Daftar atau masuk dulu untuk membuka Roadmap.');
        },

        setAuthMode(mode) {
          this.authMode = mode;
          this.authError = '';
          this.authNotice = '';
        },

        async handleMemberLogin() {
          if (!window.AuthConfig || this.authLoading) return;
          this.authLoading = true;
          this.authError = '';
          this.authNotice = '';
          try {
            const user = await window.AuthConfig.login({
              email: this.loginForm.email,
              password: this.loginForm.password
            });
            this.memberUser = user;
            this.isPremium = user.plan === 'premium';
            this.syncLoginFlags();
            this.loginForm.password = '';
            await this.afterAuthSuccess();
            this.trackEvent('member_login', { email: user.email });
          } catch (err) {
            this.authError = err.message || 'Gagal masuk.';
          } finally {
            this.authLoading = false;
          }
        },

        async handleRegister() {
          if (!window.AuthConfig || this.authLoading) return;
          this.authLoading = true;
          this.authError = '';
          this.authNotice = '';
          try {
            const result = await window.AuthConfig.register({
              name: this.registerForm.name,
              email: this.registerForm.email,
              password: this.registerForm.password,
              referred_by: this.affiliateRef || ''
            });
            const user = result.user;
            this.memberUser = user;
            this.isPremium = user.plan === 'premium';
            this.syncLoginFlags();
            this.registerForm.password = '';
            const mailNotice = result.verificationEmailSent
              ? (result.mailMode === 'log'
                  ? 'Email verifikasi ditulis ke api/mail.log (mode lokal). Buka link verifikasi di file itu.'
                  : 'Link verifikasi sudah dikirim ke email kamu. Cek inbox/spam.')
              : 'Email verifikasi gagal dikirim. Klik "Kirim Ulang Email".';
            await this.afterAuthSuccess(mailNotice + ' Verifikasi email dulu untuk membuka tab Prompt/Bonus/Premium.');
            this.trackEvent('member_register', { email: user.email });
          } catch (err) {
            this.authError = err.message || 'Gagal mendaftar.';
          } finally {
            this.authLoading = false;
          }
        },

        async handleMemberLogout() {
          if (window.AuthConfig) {
            try {
              await window.AuthConfig.logout();
            } catch (err) {}
          }
          this.clearLocalUserData();
          this.clearStoredPendingTarget();
          this.memberUser = null;
          this.isPremium = false;
          this.syncLoginFlags();
          this.authError = '';
          this.authNotice = '';
          this.memberSubTab = 'summary';
          this.authModalTab = 'member';
          this.authMode = 'login';
          this.showUnlockModal = false;
          this.showResetModal = false;
          if (['dashboard', 'prompts', 'bonus', 'premium', 'roadmap'].includes(this.activeTab)) {
            this.activeTab = 'home';
          }
          this.trackEvent('member_logout', {});
        },

        refreshAccess() {
          this.isPremium = !!(this.memberUser && this.memberUser.plan === 'premium');
        },

        async resendVerificationEmail() {
          if (!this.memberUser || this.authLoading || !window.AuthConfig) return;
          this.authLoading = true;
          this.authError = '';
          this.authNotice = '';
          try {
            const result = await window.AuthConfig.resendVerification();
            if (result.alreadyVerified) {
              this.memberUser = Object.assign({}, this.memberUser, { emailVerified: true });
              this.authNotice = 'Email sudah terverifikasi.';
              this.showUnlockModal = false;
              this.routePendingTarget();
            } else if (result.verificationEmailSent) {
              this.authNotice = result.mailMode === 'log'
                ? 'Email verifikasi baru ditulis ke api/mail.log (mode lokal). Buka link di file itu.'
                : 'Email verifikasi baru sudah dikirim. Cek inbox/spam kamu.';
            } else {
              this.authError = 'Gagal mengirim email verifikasi. Coba lagi nanti.';
            }
          } catch (err) {
            this.authError = err.message || 'Gagal mengirim email verifikasi.';
          } finally {
            this.authLoading = false;
          }
        },

        async checkEmailVerification() {
          if (!this.memberUser || !window.AuthConfig || this.authLoading) return;
          this.authLoading = true;
          this.authError = '';
          this.authNotice = '';
          try {
            const me = await window.AuthConfig.fetchMe();
            this.applyAiProviders(me.aiProviders || []);
            if (me.authenticated && me.user) {
              this.memberUser = me.user;
              this.isPremium = me.user.plan === 'premium';
            }
            if (this.isEmailVerified()) {
              await this.loadServerState();
              this.authNotice = 'Email sudah terverifikasi. Semua fitur terbuka!';
              this.showEmailVerifiedToast();
              this.showUnlockModal = false;
              this.routePendingTarget();
            } else {
              this.authNotice = 'Email belum terverifikasi. Buka link verifikasi di email kamu dulu.';
            }
          } catch (err) {
            this.authError = err.message || 'Gagal mengecek status verifikasi.';
          } finally {
            this.authLoading = false;
          }
        },

        openForgotPassword() {
          this.showUnlockModal = false;
          this.showResetModal = true;
          this.resetMode = 'request';
          this.resetEmail = (this.loginForm.email || '').trim();
          this.resetToken = '';
          this.resetPassword = '';
          this.resetPasswordConfirm = '';
          this.resetError = '';
          this.resetNotice = '';
        },

        async requestPasswordReset() {
          if (this.resetLoading || !window.AuthConfig) return;
          this.resetError = '';
          this.resetNotice = '';
          const email = (this.resetEmail || '').trim();
          if (!email || email.indexOf('@') === -1) {
            this.resetError = 'Masukkan alamat email yang valid.';
            return;
          }
          this.resetLoading = true;
          try {
            const result = await window.AuthConfig.requestPasswordReset(email);
            this.resetNotice = (result.message || 'Jika email terdaftar, link reset password sudah dikirim.')
              + ' Mode lokal: link reset ditulis di api/mail.log.';
          } catch (err) {
            this.resetError = err.message || 'Gagal mengirim link reset password.';
          } finally {
            this.resetLoading = false;
          }
        },

        async submitPasswordReset() {
          if (this.resetLoading || !window.AuthConfig) return;
          this.resetError = '';
          this.resetNotice = '';
          if (!this.resetToken) {
            this.resetError = 'Token reset tidak ditemukan. Minta link reset baru.';
            return;
          }
          if ((this.resetPassword || '').length < 8) {
            this.resetError = 'Password minimal 8 karakter.';
            return;
          }
          if (this.resetPassword !== this.resetPasswordConfirm) {
            this.resetError = 'Konfirmasi password tidak cocok.';
            return;
          }
          this.resetLoading = true;
          try {
            await window.AuthConfig.resetPassword(this.resetToken, this.resetPassword);
            this.showResetModal = false;
            this.resetToken = '';
            this.resetPassword = '';
            this.resetPasswordConfirm = '';
            this.openAuthModal('member', 'login', 'Password berhasil diubah. Silakan masuk dengan password baru.');
          } catch (err) {
            this.resetError = err.message || 'Gagal menyimpan password baru.';
          } finally {
            this.resetLoading = false;
          }
        },

        referralLink() {
          if (!this.memberUser || !this.memberUser.referralCode) return '';
          return window.location.origin + window.location.pathname + '?ref=' + encodeURIComponent(this.memberUser.referralCode);
        },

        copyReferralLink() {
          const link = this.referralLink();
          if (!link) return;
          const onCopied = () => {
            this.copiedAffiliate = true;
            setTimeout(() => { this.copiedAffiliate = false; }, 2000);
          };
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(link).then(onCopied).catch(() => this.fallbackCopy(link, onCopied));
          } else {
            this.fallbackCopy(link, onCopied);
          }
        },

        openPaymentTab() {
          this.authModalTab = 'payment';
          this.authError = '';
          this.authNotice = '';
          this.paymentError = '';
          this.paymentWarning = '';
          this.ensurePaymentReady();
        },

        ensurePaymentReady() {
          if (!this.memberUser || !this.isEmailVerified() || this.isPremium) return;
          if (this.activePayment && this.activePayment.status === 'pending') {
            this.preparePaymentQr();
            this.startPaymentPolling();
            return;
          }
          if (!this.activePayment && !this.paymentMethods.length && !this.paymentMethodsLoading) {
            this.loadPaymentMethods();
          }
        },

        async loadPaymentMethods() {
          if (this.paymentMethodsLoading || !window.AuthConfig) return;
          if (!this.memberUser || !this.isEmailVerified() || this.isPremium) return;
          this.paymentMethodsLoading = true;
          this.paymentMethodsError = '';
          try {
            const data = await window.AuthConfig.fetchPaymentMethods();
            this.paymentConfigured = !!data.configured;
            this.paymentProvider = data.provider || 'lynk';
            this.paymentProviderLabel = data.providerLabel || (this.paymentProvider === 'lynk' ? 'Lynk.id' : 'WijayaPay');
            this.paymentEnvironment = data.environment || 'production';
            this.premiumPrice = Number(data.premiumPrice) || 59000;
            this.paymentMethods = Array.isArray(data.methods) ? data.methods : [];
            this.paymentMethodsError = data.error || '';
            this.paymentPhoneRequired = !!data.requiresPhone;
            if (!this.selectedPaymentMethod || !this.paymentMethods.some(item => item.code === this.selectedPaymentMethod)) {
              const preferred = this.paymentMethods.find(item => this.isQrisPaymentMethod(item)) || this.paymentMethods[0];
              this.selectedPaymentMethod = preferred ? preferred.code : '';
            }
          } catch (err) {
            this.paymentMethodsError = err.message || 'Gagal memuat metode pembayaran.';
          } finally {
            this.paymentMethodsLoading = false;
          }
        },

        isQrisPaymentMethod(method) {
          if (!method) return false;
          const flow = String(method.paymentFlow || '').toLowerCase();
          const name = String(method.name || '');
          const code = String(method.code || '').toUpperCase();
          return flow === 'qr' || /qris/i.test(name) || code === 'SP';
        },

        selectedPaymentMethodInfo() {
          const method = this.paymentMethods.find(item => item.code === this.selectedPaymentMethod) || null;
          if (!method) return '';
          const name = method.name || method.code;
          const parts = [];
          if (Number(method.feeAmount) > 0) parts.push(this.formatRupiah(Number(method.feeAmount)));
          if (method.feePercent && Number(method.feePercent) > 0) parts.push(method.feePercent + '%');
          if (!parts.length) return name;
          const feeText = parts.join(' + ');
          return method.typeFee === 'customer'
            ? name + ' • biaya layanan ditambahkan ke total bayar (' + feeText + ')'
            : name + ' • biaya layanan ditanggung merchant (' + feeText + ')';
        },

        resetPaymentCheckout() {
          this.stopPaymentPolling();
          this.activePayment = null;
          this.paymentQrDataUrl = '';
          this.paymentError = '';
          this.paymentNotice = '';
          this.paymentWarning = '';
          this.paymentSuccess = false;
          this.paymentStatusLoading = false;
        },

        async createPayment() {
          if (this.paymentLoading || !window.AuthConfig) return;
          this.paymentError = '';
          this.paymentNotice = '';
          this.paymentWarning = '';
          if (!this.memberUser) {
            this.authModalTab = 'member';
            this.authMode = 'login';
            this.authNotice = 'Masuk dulu untuk membuat pembayaran.';
            return;
          }
          if (!this.isEmailVerified()) {
            this.authError = 'Verifikasi email dulu sebelum melakukan pembayaran.';
            return;
          }
          if (this.isPremium) {
            this.paymentNotice = 'Akun kamu sudah Premium.';
            return;
          }
          if (!this.selectedPaymentMethod) {
            this.paymentError = 'Pilih metode pembayaran terlebih dahulu.';
            return;
          }
          if (!this.paymentConfigured) {
            this.paymentError = this.paymentMethodsError || 'Pembayaran online belum dikonfigurasi.';
            return;
          }
          const phone = String(this.paymentPhone || '').trim();
          if (this.paymentPhoneRequired && phone === '') {
            this.paymentError = 'Nomor WhatsApp/telepon wajib diisi untuk metode ini.';
            return;
          }
          this.paymentLoading = true;
          try {
            const data = await window.AuthConfig.createPayment(this.selectedPaymentMethod, phone);
            this.activePayment = data.transaction;
            this.paymentSuccess = false;
            this.preparePaymentQr();
            if (this.activePayment && this.activePayment.status === 'pending') {
              this.startPaymentPolling();
            }
            this.trackEvent('premium_payment_created', {
              method: this.selectedPaymentMethod,
              ref: this.activePayment ? this.activePayment.refId : ''
            });
          } catch (err) {
            this.paymentError = err.message || 'Gagal membuat pembayaran.';
          } finally {
            this.paymentLoading = false;
          }
        },

        async checkPaymentStatus(manual) {
          if (!this.activePayment || !this.activePayment.refId || this.paymentStatusLoading || !window.AuthConfig) return;
          this.paymentStatusLoading = true;
          if (manual) {
            this.paymentWarning = '';
            this.paymentError = '';
          }
          try {
            const data = await window.AuthConfig.checkPaymentStatus(this.activePayment.refId);
            if (data.transaction) {
              this.activePayment = data.transaction;
              this.preparePaymentQr();
              if (data.warning && manual) this.paymentWarning = data.warning;
              if (this.activePayment.status === 'paid') {
                await this.handlePaymentPaid();
              } else if (['expired', 'failed', 'refunded'].includes(this.activePayment.status)) {
                this.stopPaymentPolling();
              }
            }
          } catch (err) {
            if (manual) this.paymentError = err.message || 'Gagal mengecek status pembayaran.';
          } finally {
            this.paymentStatusLoading = false;
          }
        },

        async handlePaymentPaid() {
          this.stopPaymentPolling();
          this.paymentSuccess = true;
          this.paymentNotice = 'Pembayaran berhasil diverifikasi. Premium aktif otomatis.';
          if (window.AuthConfig) {
            try {
              const me = await window.AuthConfig.fetchMe();
              if (me.authenticated && me.user) {
                this.memberUser = me.user;
                this.isPremium = me.user.plan === 'premium';
                this.syncLoginFlags();
              }
            } catch (err) {}
          }
          this.trackEvent('premium_unlocked', { source: this.paymentProvider || 'payment' });
        },

        preparePaymentQr() {
          this.paymentQrDataUrl = '';
          const payment = this.activePayment;
          if (!payment || payment.status !== 'pending' || payment.qrImage || !payment.qrString) return;
          const generator = window.qrcode;
          if (typeof generator !== 'function') return;
          try {
            const qr = generator(0, 'M');
            qr.addData(String(payment.qrString));
            qr.make();
            const dataUrl = qr.createDataURL(5, 2);
            if (this.activePayment && this.activePayment.refId === payment.refId) {
              this.paymentQrDataUrl = dataUrl;
            }
          } catch (err) {
            this.paymentQrDataUrl = '';
          }
        },

        startPaymentPolling() {
          this.stopPaymentPolling();
          if (!this.activePayment || this.activePayment.status !== 'pending') return;
          this.paymentPollTimer = setInterval(() => {
            if (!this.showUnlockModal || this.authModalTab !== 'payment' || !this.activePayment || this.activePayment.status !== 'pending') {
              this.stopPaymentPolling();
              return;
            }
            this.checkPaymentStatus(false);
          }, 8000);
        },

        stopPaymentPolling() {
          if (this.paymentPollTimer) {
            clearInterval(this.paymentPollTimer);
            this.paymentPollTimer = null;
          }
        },

        openPremiumCTA() {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar gratis dulu, verifikasi email, lalu aktifkan Premium.');
            return;
          }
          if (!this.isEmailVerified()) {
            this.openAuthModal('member', null, 'Verifikasi email dulu sebelum aktivasi Premium.');
            return;
          }
          if (!this.isPremium) {
            this.openAuthModal('payment');
            return;
          }
          this.openAuthModal('member');
        },

        startDiagnosisCTA() {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar gratis dulu untuk mulai Diagnosis Bisnis 1 Menit.');
            return;
          }
          this.handleDiagnosisAction();
        },

        activeAiProvider() {
          return this.aiProviders.find(provider => provider.id === this.aiProvider) || null;
        },

        aiProviderMissingKey() {
          const provider = this.activeAiProvider();
          return !!(provider && provider.configured === false);
        },

        openAiKeyModal() {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar dulu untuk mengatur API Key AI.');
            return;
          }
          if (!this.isEmailVerified()) {
            this.openAuthModal('member', null, 'Verifikasi email dulu untuk mengatur API Key AI.');
            return;
          }
          if (!this.isPremium) {
            this.openAuthModal('payment');
            this.authNotice = 'Pengaturan API Key AI khusus pengguna Premium.';
            return;
          }
          this.aiKeyInput = '';
          this.aiKeyError = '';
          this.aiKeyNotice = '';
          this.showAiKeyModal = true;
          this.refreshAiKeyStatus();
        },

        closeAiKeyModal() {
          this.showAiKeyModal = false;
          this.aiKeyInput = '';
          this.aiKeyError = '';
          this.aiKeyNotice = '';
        },

        async refreshAiKeyStatus() {
          if (!window.AuthConfig || typeof window.AuthConfig.fetchAiKeyStatus !== 'function') return;
          try {
            const data = await window.AuthConfig.fetchAiKeyStatus();
            if (Array.isArray(data.providers)) {
              this.applyAiProviders(data.providers);
            }
          } catch (err) {
            this.aiKeyError = err.message || 'Gagal memuat status API Key AI.';
          }
        },

        async saveAiKeyUser() {
          if (this.aiKeySaving || !window.AuthConfig) return;
          this.aiKeyError = '';
          this.aiKeyNotice = '';
          const apiKey = String(this.aiKeyInput || '').trim();
          if (apiKey.length < 8) {
            this.aiKeyError = 'Masukkan API key yang valid (minimal 8 karakter).';
            return;
          }
          this.aiKeySaving = true;
          try {
            const data = await window.AuthConfig.saveAiKey(this.aiProvider, apiKey);
            if (Array.isArray(data.providers)) {
              this.applyAiProviders(data.providers);
            }
            this.aiKeyInput = '';
            this.aiKeyNotice = data.message || 'API key berhasil disimpan.';
          } catch (err) {
            this.aiKeyError = err.message || 'Gagal menyimpan API key.';
          } finally {
            this.aiKeySaving = false;
          }
        },

        async deleteAiKeyUser() {
          if (this.aiKeySaving || !window.AuthConfig) return;
          if (!window.confirm('Hapus API key AI milikmu untuk provider ini?')) return;
          this.aiKeyError = '';
          this.aiKeyNotice = '';
          this.aiKeySaving = true;
          try {
            const data = await window.AuthConfig.deleteAiKey(this.aiProvider);
            if (Array.isArray(data.providers)) {
              this.applyAiProviders(data.providers);
            }
            this.aiKeyNotice = data.message || 'API key dihapus.';
          } catch (err) {
            this.aiKeyError = err.message || 'Gagal menghapus API key.';
          } finally {
            this.aiKeySaving = false;
          }
        },

        async runAi(key, promptItem) {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar dulu untuk menggunakan AI.');
            return;
          }
          if (!this.isEmailVerified()) {
            this.openAuthModal('member', null, 'Verifikasi email dulu untuk menggunakan AI.');
            return;
          }
          if (!this.isPremium) {
            this.openAuthModal('payment');
            this.authNotice = 'Fitur Tanya AI khusus pengguna Premium.';
            return;
          }
          if (this.aiLoadingKey || !window.AuthConfig) return;
          const prompt = this.buildPrompt(promptItem);
          this.aiLoadingKey = key;
          this.aiErrors = Object.assign({}, this.aiErrors, { [key]: '' });
          try {
            const data = await window.AuthConfig.runAi(this.aiProvider, prompt);
            this.aiOutputs = Object.assign({}, this.aiOutputs, {
              [key]: {
                provider: data.provider,
                model: data.model,
                text: data.text,
                createdAt: new Date().toISOString()
              }
            });
            this.trackEvent('ai_prompt_run', { provider: data.provider, model: data.model });
          } catch (err) {
            this.aiErrors = Object.assign({}, this.aiErrors, { [key]: err.message || 'Gagal menjalankan AI.' });
            if (err.status === 401) {
              await this.handleMemberLogout();
              this.openAuthModal('member', 'login', 'Sesi berakhir. Silakan masuk kembali.');
            } else if (err.code === 'premium_required') {
              this.refreshAccess();
              this.openAuthModal('payment');
              this.authNotice = err.message || 'Fitur ini khusus pengguna Premium.';
            }
          } finally {
            this.aiLoadingKey = null;
          }
        },

        aiOutputFor(key) {
          return this.aiOutputs[key] || null;
        },

        aiErrorFor(key) {
          return this.aiErrors[key] || '';
        },

        copyAiOutput(key) {
          const output = this.aiOutputs[key];
          if (!output) return;
          const onCopied = () => {
            this.copiedAiKey = key;
            setTimeout(() => {
              if (this.copiedAiKey === key) this.copiedAiKey = null;
            }, 2000);
          };
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(output.text).then(onCopied).catch(() => this.fallbackCopy(output.text, onCopied));
          } else {
            this.fallbackCopy(output.text, onCopied);
          }
        },

        switchTab(tab) {
          if ((tab === 'dashboard' || tab === 'roadmap') && !this.memberUser) {
            this.rememberPendingTarget({ tab: tab });
            this.openAuthModal('member', 'register', tab === 'dashboard' ? 'Daftar atau masuk dulu untuk membuka Dashboard.' : 'Daftar atau masuk dulu untuk membuka Roadmap.');
            return;
          }
          const gatedTabs = ['prompts', 'bonus', 'premium'];
          if (gatedTabs.includes(tab)) {
            if (!this.memberUser) {
              this.rememberPendingTarget({ tab: tab });
              this.openAuthModal('member', 'register', 'Daftar dulu untuk membuka tab ini.');
              return;
            }
            if (!this.isEmailVerified()) {
              this.rememberPendingTarget({ tab: tab });
              this.openAuthModal('member', null, 'Verifikasi email dulu untuk membuka tab ini.');
              return;
            }
          }
          this.activeTab = tab;
          this.copiedPromptIdx = null;
          if (['prompts', 'bonus', 'premium'].includes(tab)) {
            this.applyBusinessProfile();
          }
        },

        toggleCaraPakai() {
          this.caraPakaiOpen = !this.caraPakaiOpen;
          if (!this.caraPakaiOpen) {
            localStorage.setItem('umkm_onboarded', 'true');
          }
        },

        daftarBab: [
          {
            title: "Bab 1: Riset Pasar",
            desc: "Pahami siapa calon pembeli dan bukti lapangan sebelum berjualan.",
            prompts: [
              {
                name: "Prompt Hipotesis & Profil Pasar",
                guide: "Isi data usahamu untuk menggali profil calon pembeli.",
                fields: {
                  jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Kuliner Sarapan", value: "" },
                  lokasi: { label: "Area / Lokasi", placeholder: "misal: Perumahan Sedhah Ayu", value: "" },
                  target: { label: "Target Pembeli", placeholder: "misal: Pekerja kantor & Ibu rumah tangga", value: "" }
                },
                template: "Bantu saya memahami pasar untuk ide usaha {jenisUsaha} di {lokasi} dengan target {target}.\n1. Hipotesis awal kebutuhan mereka\n2. Profil calon pelanggan\n3. Daftar pertanyaan wawancara\n4. Hal yang perlu diobservasi\n5. Daftar pesaing lokal."
              }
            ]
          },
          {
            title: "Bab 2: Needs & Wants",
            desc: "Gali kebutuhan dasar dan preferensi spesifik pelanggan.",
            prompts: [
              {
                name: "Prompt Pemeta Needs & Wants",
                guide: "Membedakan apa yang mereka butuhkan vs apa yang mereka inginkan.",
                fields: {
                  jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian", value: "" },
                  produk: { label: "Produk/Layanan", placeholder: "misal: Paket Makan Siang Kantor", value: "" }
                },
                template: "Saya memiliki usaha {jenisUsaha} dengan produk {produk}. Bantu saya memahami kebutuhan dasar (needs) mereka dan preferensi spesifik (wants) yang penting saat memilih produk saya."
              }
            ]
          },
          {
            title: "Bab 3: Keunggulan Kompetitif",
            desc: "Temukan pembeda usahamu agar tidak sekadar perang harga.",
            prompts: [
              {
                name: "Prompt Pembeda Usaha",
                guide: "Temukan keunggulan kompetitif usahamu agar tidak sekadar perang harga.",
                fields: {
                  jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian", value: "" },
                  produkUnggulan: { label: "Produk/Layanan Unggulan", placeholder: "misal: Paket Makan Siang Kantor", value: "" },
                  keunggulan: { label: "Keunggulan Utama / USP (jika ada)", placeholder: "misal: Bumbu rahasia keluarga, antar cepat 30 menit", value: "" },
                  pesaingUtama: { label: "Pesaing Utama", placeholder: "misal: Katering sekitar kantor, warteg", value: "" }
                },
                template: "Saya memiliki usaha {jenisUsaha} dengan produk unggulan {produkUnggulan}. Keunggulan utama yang sudah saya miliki: {keunggulan}. Pesaing utama saya adalah {pesaingUtama}. Bantu saya menemukan keunggulan kompetitif yang sulit ditiru pesaing:\n1. Analisis kekuatan dan kelemahan pesaing\n2. Identifikasi pembeda unik usaha saya\n3. Strategi positioning yang tepat\n4. Cara mengkomunikasikan keunggulan ke pelanggan\n5. Hal yang harus dihindari agar tidak sekadar perang harga."
              }
            ]
          },
          {
            title: "Bab 4: Marketing",
            desc: "Susun strategi pemasaran yang efektif untuk usahamu.",
            prompts: [
              {
                name: "Prompt Strategi Marketing",
                guide: "Susun strategi pemasaran yang efektif untuk usahamu.",
                fields: {
                  jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian", value: "" },
                  produk: { label: "Produk/Layanan", placeholder: "misal: Paket Makan Siang Kantor", value: "" },
                  targetPembeli: { label: "Target Pembeli", placeholder: "misal: Pekerja kantor", value: "" },
                  channel: { label: "Channel Pemasaran", placeholder: "misal: Instagram, WhatsApp, TikTok", value: "" }
                },
                template: "Saya memiliki usaha {jenisUsaha} yang menjual {produk} kepada {targetPembeli}. Channel pemasaran yang saya gunakan: {channel}. Bantu saya menyusun strategi marketing:\n1. Pesan utama (value proposition) yang menarik target pembeli\n2. Channel pemasaran yang paling efektif dan cara memaksimalkannya\n3. Konten yang resonan dengan target pembeli\n4. Strategi promosi yang sesuai budget UMKM\n5. Metrik keberhasilan dan cara mengukurnya\n6. Rencana 30 hari untuk meningkatkan visibilitas dan penjualan."
              }
            ]
          },
          {
            title: "Bab 5: Customer Experience",
            desc: "Kelola pengalaman pelanggan agar mereka kembali.",
            prompts: [
              {
                name: "Prompt Customer Experience",
                guide: "Kelola pengalaman pelanggan agar mereka kembali.",
                fields: {
                  jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian", value: "" },
                  pertanyaanUmum: { label: "Pertanyaan Umum Pelanggan", placeholder: "misal: Harga, cara pesan, jam operasional", value: "" },
                  masalahAnonim: { label: "Masukan/Masalah (sudah dianonimkan)", placeholder: "misal: Pesanan terlambat, rasa kurang pas", value: "" }
                },
                template: "Saya menjalankan usaha {jenisUsaha}. Pelanggan sering bertanya tentang {pertanyaanUmum} dan pernah memberi masukan seperti {masalahAnonim}. Bantu saya mengelompokkan masukan, membuat perbaikan pengalaman pelanggan, menyusun dan membuat pesan tindak lanjut yang sopan dan tidak memaksa."
              }
            ]
          }
        ],

        bonusList: [
          {
            type: "calculator",
            title: "Kalkulator HPP Otomatis",
            desc: "Hitung harga pokok penjualan per unit. Isi biaya per batch dan jumlah unit, lalu lihat HPP, harga jual saran, dan profit.",
            url: "https://drive.google.com/drive/folders/1IJzK5Vnbg-AZ8VN5vBS1_HhTuWqCkfpQ?usp=sharing",
            icon: "fa-solid fa-calculator",
            fields: {
              bahanBaku: { label: "Biaya Bahan Baku (per batch)", placeholder: "misal: 500000", value: "" },
              tenagaKerja: { label: "Biaya Tenaga Kerja (per batch)", placeholder: "misal: 200000", value: "" },
              overhead: { label: "Biaya Overhead (per batch)", placeholder: "misal: 100000", value: "" },
              jumlahUnit: { label: "Jumlah Unit per Batch", placeholder: "misal: 100", value: "" },
              margin: { label: "Margin yang Diinginkan (%)", placeholder: "misal: 30", value: "" }
            },
            result: null
          },
          {
            type: "prompt",
            title: "Prompt WA Customer Service",
            guide: "Template respons WhatsApp untuk customer service.",
            fields: {
              jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian", value: "" },
              namaBrand: { label: "Nama Brand", placeholder: "misal: Dapur Mama", value: "" },
              toneKomunikasi: { label: "Tone Komunikasi", placeholder: "misal: Ramah, profesional", value: "" }
            },
            template: "Usaha saya adalah {jenisUsaha} dengan brand {namaBrand}. Tone komunikasi yang diinginkan: {toneKomunikasi}. Bantu saya membuat template respons WhatsApp untuk customer service:\n1. Sambutan pembuka (greeting)\n2. Respons pertanyaan harga/produk\n3. Respons ketersediaan stok\n4. Respons cara pemesanan\n5. Respons komplain dan permintaan maaf\n6. Penutup dan follow-up."
          },
          {
            type: "prompt",
            title: "Prompt WA Marketing",
            guide: "Template pesan WhatsApp untuk promosi dan marketing.",
            fields: {
              produk: { label: "Produk yang Dipromosikan", placeholder: "misal: Paket Makan Siang Kantor", value: "" },
              promo: { label: "Promo yang Berjalan", placeholder: "misal: Diskon 10% untuk pesanan 5 box", value: "" },
              targetPembeli: { label: "Target Pembeli", placeholder: "misal: Pekerja kantor", value: "" }
            },
            template: "Produk yang dipromosikan: {produk}. Promo yang sedang berjalan: {promo}. Target pembeli: {targetPembeli}. Bantu saya membuat template pesan WhatsApp untuk marketing:\n1. Pesan broadcast promo (singkat dan menarik)\n2. Pesan personal untuk pelanggan lama\n3. Pesan follow-up untuk yang belum beli\n4. Pesan upsell/cross-sell\n5. Pesan testimoni dan social proof."
          },
          {
            type: "prompt",
            title: "Prompt Checklist Aksi 7 Hari Persiapan Bisnis",
            guide: "Susun checklist aksi 7 hari untuk mempersiapkan bisnis baru atau meluncurkan produk baru.",
            fields: {
              jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian, Toko Roti", value: "" },
              produk: { label: "Produk/Layanan", placeholder: "misal: Paket Makan Siang, Roti Artisan", value: "" },
              targetPembeli: { label: "Target Pembeli", placeholder: "misal: Pekerja kantor, Ibu rumah tangga", value: "" },
              budget: { label: "Budget Persiapan", placeholder: "misal: Rp 500.000, Rp 1.000.000", value: "" },
              waktuLuang: { label: "Waktu yang Tersedia per Hari", placeholder: "misal: 2 jam, 4 jam", value: "" }
            },
            template: "Saya akan memulai/meluncurkan usaha dengan detail berikut:\n- Jenis usaha: {jenisUsaha}\n- Produk/layanan: {produk}\n- Target pembeli: {targetPembeli}\n- Budget persiapan: {budget}\n- Waktu yang tersedia per hari: {waktuLuang}\n\nBantu saya menyusun checklist aksi 7 hari untuk mempersiapkan bisnis ini dengan format berikut:\n\nHARI 1 â€” Riset & Validasi:\n- [ ] Tentukan niche dan target pasar spesifik\n- [ ] Riset 3 pesaing terdekat (harga, kekuatan, kelemahan)\n- [ ] Wawancara 5 calon pelanggan (pertanyaan kunci)\n- [ ] Validasi ide dengan pre-order atau survei\n- Output: 1 paragraf kesimpulan riset\n\nHARI 2 â€” Produk & HPP:\n- [ ] Tentukan spesifikasi produk (bahan, ukuran, kualitas)\n- [ ] Hitung HPP (bahan baku, tenaga kerja, overhead)\n- [ ] Tentukan harga jual dan margin\n- [ ] Buat 1 prototipe / sample produk\n- Output: HPP per unit dan harga jual saran\n\nHARI 3 â€” Branding & Identitas:\n- [ ] Pilih nama bisnis yang mudah diingat\n- [ ] Buat logo sederhana (Canva)\n- [ ] Tentukan warna brand (2-3 warna)\n- [ ] Buat tagline (1 kalimat)\n- Output: Nama, logo, warna, tagline\n\nHARI 4 â€” Channel & Setup:\n- [ ] Buat akun media sosial (IG, TikTok, WA Business)\n- [ ] Siapkan template chat WhatsApp (greeting, katalog, harga)\n- [ ] Buat Google Business Profile (jika ada lokasi fisik)\n- [ ] Siapkan metode pembayaran (transfer, QRIS, COD)\n- Output: Semua channel siap digunakan\n\nHARI 5 â€” Konten & Foto:\n- [ ] Foto produk (minimal 5 foto: flat lay, close-up, lifestyle, packaging, behind the scene)\n- [ ] Edit foto (Snapseed/Canva)\n- [ ] Tulis caption untuk 3 postingan pertama\n- [ ] Siapkan hashtag (10-15 hashtag)\n- Output: 5 foto + 3 caption + hashtag\n\nHARI 6 â€” Soft Launch:\n- [ ] Posting konten pertama di media sosial\n- [ ] Kirim pesan ke 10 orang terdekat (keluarga, teman, tetangga)\n- [ ] Tawarkan promo soft launch (diskon/bonus untuk 5 pembeli pertama)\n- [ ] Minta testimoni dari pembeli pertama\n- Output: Minimal 3 pesanan pertama\n\nHARI 7 â€” Evaluasi & Rencana:\n- [ ] Review hasil 6 hari (berapa pesanan, feedback, masalah)\n- [ ] Identifikasi 3 hal yang berhasil dan 3 hal yang perlu diperbaiki\n- [ ] Susun rencana minggu depan (konten, promosi, perbaikan)\n- [ ] Tetapkan target minggu depan (jumlah pesanan, follower, review)\n- Output: Laporan singkat + rencana minggu 2\n\nBONUS: Checklist peralatan minimal (sesuai budget):\n- HP dengan kamera yang layak\n- Kain/tekstur untuk background foto\n- Lampu (natural atau lampu meja)\n- Kemasan produk (plastik, box, stiker)\n- Alat tulis / catatan keuangan"
          },
        ],

        premiumList: [
          {
            type: "prompt",
            name: "Prompt Audit Google Business Profile",
            guide: "Audit mandiri profil Google Business kamu. Isi semua data agar AI menghasilkan checklist, scoring, dan rekomendasi perbaikan yang spesifik.",
            fields: {
              namaBisnis: { label: "Nama Bisnis", placeholder: "misal: Dapur Mama Catering", value: "" },
              kategori: { label: "Kategori Bisnis (di GBP)", placeholder: "misal: Katering, Restoran, Toko Roti", value: "" },
              lokasi: { label: "Kota / Area Layanan", placeholder: "misal: Jakarta Selatan", value: "" },
              jamOperasional: { label: "Jam Operasional", placeholder: "misal: Senin-Sabtu 08:00-17:00", value: "" },
              jumlahFoto: { label: "Jumlah Foto di Profil", placeholder: "misal: 5 foto", value: "" },
              jumlahReview: { label: "Jumlah Review", placeholder: "misal: 12 review", value: "" },
              ratingRataRata: { label: "Rating Rata-rata", placeholder: "misal: 4.5 bintang", value: "" },
              deskripsiSaatIni: { label: "Deskripsi Profil Saat Ini (jika ada)", placeholder: "misal: Katering sehat untuk kantor", value: "" }
            },
            template: "Saya memiliki bisnis Google Business Profile dengan data berikut:\n- Nama bisnis: {namaBisnis}\n- Kategori: {kategori}\n- Lokasi/area layanan: {lokasi}\n- Jam operasional: {jamOperasional}\n- Jumlah foto di profil: {jumlahFoto}\n- Jumlah review: {jumlahReview}\n- Rating rata-rata: {ratingRataRata}\n- Deskripsi profil saat ini: {deskripsiSaatIni}\n\nBantu saya melakukan self-audit Google Business Profile dengan format berikut:\n\n1. CHECKLIST KELENGKAPAN (beri skor 0/1 per item):\n   - Nama bisnis sesuai nama resmi\n   - Kategori utama tepat dan spesifik\n   - Alamat / area layanan lengkap\n   - Nomor telepon aktif\n   - Website / link booking\n   - Jam operasional terisi dan akurat\n   - Deskripsi bisnis (min 250 karakter, mengandung kata kunci)\n   - Minimal 10 foto (logo, cover, produk, interior, tim)\n   - Atribut bisnis (pembayaran, aksesibilitas, dll)\n   - Produk/layanan terdaftar\n\n2. SKOR TOTAL (X/10) dan kategori: Lemah / Cukup / Baik / Excellent\n\n3. EVALUASI PER ASPEK (beri penilaian dan rekomendasi):\n   - Visibilitas (apakah mudah ditemukan di pencarian lokal?)\n   - Kepercayaan (apakah profil terlihat profesional dan terpercaya?)\n   - Konversi (apakah profil mendorong pelanggan untuk menghubungi/memesan?)\n\n4. REKOMENDASI PRIORITAS (urutkan dari yang paling penting):\n   - 3 tindakan segera (minggu ini)\n   - 3 tindakan jangka pendek (bulan ini)\n   - 3 tindakan jangka panjang (3 bulan ke depan)\n\n5. TEMPLATE DESKRIPSI SEO (tulis ulang deskripsi profil yang optimal, max 750 karakter, mengandung kata kunci lokal)\n\n6. STRATEGI REVIEW (cara mendapatkan 5 review positif dalam 2 minggu)\n\n7. IDE POSTINGAN GBP (5 ide postingan yang bisa langsung dibuat)"
          },
          {
            type: "prompt",
            name: "Prompt Foto Produk Profesional",
            guide: "Siapkan foto terbaik produk Anda, lampirkan bersamaan dengan salinan prompt AI. AI akan merubahnya menjadi lebih profesional dan tetap realistis. Isi detail agar AI dapat menghasilkan output yang sesuai imajinasi Anda",
            fields: {
              produk: { label: "Produk yang Difoto", placeholder: "misal: Nasi Box, Kue Tart, Paket Sembako", value: "" },
              platform: { label: "Platform Posting", placeholder: "misal: Instagram Feed, WhatsApp Status, TikTok", value: "", options: ["Instagram Feed", "Instagram Stories", "WhatsApp Status", "TikTok", "Facebook", "Marketplace"] },
              gaya: { label: "Gaya Foto", placeholder: "", value: "", options: ["Minimalis", "Vintage", "Modern", "Rustic", "Aesthetic", "Bold", "Clean", "Moody"] },
              pencahayaan: { label: "Pencahayaan", placeholder: "", value: "", options: ["Natural (cahaya matahari)", "Studio (lampu buatan)", "Dramatic (kontras tinggi)", "Soft (lembut)", "Warm (hangat)", "Cool (dingin)"] },
              background: { label: "Background", placeholder: "", value: "", options: ["Putih bersih", "Gradient warna", "Tekstur (kayu/marmer)", "Outdoor/alam", "Warna solid", "Transparan"] },
              sudut: { label: "Sudut Foto", placeholder: "", value: "", options: ["Flat lay (dari atas)", "Eye level (sejajar)", "45 derajat", "Close-up (detail)", "Wide angle (luas)", "Macro (sangat dekat)"] },
              suasana: { label: "Suasana/Mood", placeholder: "", value: "", options: ["Mewah", "Casual", "Clean", "Elegan", "Fun", "Profesional", "Homey"] }
            },
             template: "Saya punya foto produk biasa (terlampir). Tolong buat foto produk ini terlihat lebih menarik, creative, dan enak dilihat dengan gaya berikut:\n- Produk: {produk}\n- Platform posting: {platform}\n- Gaya foto: {gaya}\n- Pencahayaan: {pencahayaan}\n- Background: {background}\n- Sudut foto: {sudut}\n- Suasana/mood: {suasana}\n\nTransformasikan foto produk yang saya lampirkan agar:\n1. Produk terlihat lebih menonjol dan profesional\n2. Pencahayaan membuat produk terlihat segar dan menarik\n3. Background mendukung produk tanpa mengganggu\n4. Komposisi dan sudut foto membuat produk terlihat premium\n5. Suasana/mood sesuai dengan gaya yang dipilih\n6. Hasil akhir terlihat seperti foto studio yang creative dan enak dilihat\n\nBerikan juga saran singkat (2-3 kalimat) tentang kenapa transformasi ini membuat produk lebih menarik untuk pembeli."
          },
          {
            type: "prompt",
            name: "Prompt Desain Event Launching Produk",
            guide: "Rancang event launching produk dari konsep hingga follow-up. Isi detail agar AI menghasilkan timeline dan strategi yang realistis.",
            fields: {
              produk: { label: "Produk yang Diluncurkan", placeholder: "misal: Menu Baru Paket Hemat, Produk Skincare", value: "" },
              tanggalLaunch: { label: "Tanggal Launching", placeholder: "misal: 15 Maret 2026", value: "" },
              targetAudience: { label: "Target Audience", placeholder: "misal: Pekerja kantor area Sudirman", value: "" },
              budget: { label: "Budget Event", placeholder: "misal: Rp 500.000, Rp 0 (online only)", value: "" },
              channel: { label: "Channel Promosi", placeholder: "misal: Instagram, WhatsApp, TikTok, offline", value: "" },
              tujuanEvent: { label: "Tujuan Event", placeholder: "misal: Penjualan, brand awareness, dapat testimoni", value: "" }
            },
            template: "Saya akan meluncurkan produk dengan detail berikut:\n- Produk: {produk}\n- Tanggal launching: {tanggalLaunch}\n- Target audience: {targetAudience}\n- Budget event: {budget}\n- Channel promosi: {channel}\n- Tujuan event: {tujuanEvent}\n\nBantu saya merancang event launching dengan format berikut:\n\n1. KONSEP & TEMA:\n   - Nama event (catchy, mudah diingat)\n   - Tema visual (warna, dekorasi, dress code)\n   - Value proposition utama\n\n2. TIMELINE PERSIAPAN:\n   - H-30: Perencanaan dan budgeting\n   - H-14: Produksi konten dan undangan\n   - H-7: Teaser dan konfirmasi peserta\n   - H-3: Final check dan reminder\n   - H-1: Setup dan rehearsal\n   - H-day: Eksekusi\n   - H+1 to H+7: Follow-up\n\n3. STRATEGI PROMOSI:\n   - Pre-event (teaser, countdown, early bird)\n   - During event (live, stories, hashtag)\n   - Post-event (recap, testimoni, thank you)\n   - Alokasi budget per channel\n\n4. AKTIVITAS INTERAKTIF:\n   - Ice breaker (5 menit)\n   - Product demo / sampling\n   - Q&A session\n   - Giveaway / lucky draw\n   - Photo booth / UGC moment\n\n5. FOLLOW-UP PASCA EVENT:\n   - Template pesan thank you\n   - Cara konversi peserta jadi pembeli\n   - Strategi testimoni dan review\n   - Retargeting untuk yang belum beli\n\n6. METRIK KEBERHASILAN:\n   - Jumlah peserta\n   - Engagement rate\n   - Konversi penjualan\n   - Cost per acquisition\n   - NPS (Net Promoter Score)"
          },
          {
            type: "prompt",
            name: "Prompt Content Plan 30 Hari",
            guide: "Susun jadwal konten sebulan penuh yang terstruktur. Isi detail agar AI menghasilkan kalender konten yang realistis.",
            fields: {
              jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian, Toko Roti", value: "" },
              platform: { label: "Platform Utama", placeholder: "misal: Instagram, TikTok, Facebook", value: "" },
              tujuanKonten: { label: "Tujuan Konten", placeholder: "misal: Meningkatkan penjualan, brand awareness", value: "" },
              frekuensiPosting: { label: "Frekuensi Posting", placeholder: "misal: 1x sehari, 3x seminggu", value: "" },
              targetAudience: { label: "Target Audience", placeholder: "misal: Ibu rumah tangga, pekerja kantor", value: "" },
              jamPosting: { label: "Jam Posting Optimal (jika tahu)", placeholder: "misal: 07:00, 12:00, 19:00", value: "" }
            },
            template: "Saya memiliki usaha dengan detail berikut:\n- Jenis usaha: {jenisUsaha}\n- Platform: {platform}\n- Tujuan konten: {tujuanKonten}\n- Frekuensi posting: {frekuensiPosting}\n- Target audience: {targetAudience}\n- Jam posting optimal: {jamPosting}\n\nBantu saya menyusun content plan 30 hari dengan format berikut:\n\n1. BREAKDOWN TEMA MINGGUAN:\n   - Minggu 1: Awareness (kenalan dengan brand)\n   - Minggu 2: Edukasi (tips, manfaat, behind the scene)\n   - Minggu 3: Engagement (interaksi, polling, UGC)\n   - Minggu 4: Konversi (promo, testimoni, CTA)\n\n2. KALENDER KONTEN 30 HARI (tabel: Hari | Tanggal | Jenis Konten | Tema | Caption Singkat | Hashtag)\n\n3. JENIS KONTEN PER HARI:\n   - Senin: Edukasi (tips/carousel)\n   - Selasa: Behind the scene (video/stories)\n   - Rabu: Promo/produk (feed)\n   - Kamis: Testimoni/UGC (repost)\n   - Jumat: Engagement (polling/Q&A)\n   - Sabtu: Lifestyle (relatable content)\n   - Minggu: Recap/highlight (stories)\n\n4. TEMPLATE CAPTION (5 template yang bisa langsung dipakai):\n   - Template edukasi\n   - Template promo\n   - Template testimoni\n   - Template behind the scene\n   - Template engagement\n\n5. HASHTAG STRATEGY:\n   - 3 hashtag brand (konsisten)\n   - 5 hashtag niche (spesifik)\n   - 5 hashtag lokal (kota/area)\n   - 3 hashtag trending (rotasi)\n\n6. METRIK EVALUASI (apa yang diukur setiap minggu):\n   - Reach & impressions\n   - Engagement rate\n   - Follower growth\n   - Click-through rate\n   - Konversi (DM/pesan masuk)"
          },
          {
            type: "prompt",
            name: "Prompt Growth Akun Medsos 30 Hari",
            guide: "Strategi pertumbuhan akun media sosial yang realistis. Isi detail agar AI menghasilkan rencana yang actionable.",
            fields: {
              akunMedsos: { label: "Akun Media Sosial", placeholder: "misal: @dapurmama.id", value: "" },
              niche: { label: "Niche / Bidang", placeholder: "misal: Katering sehat, Toko roti rumahan", value: "" },
              platform: { label: "Platform Utama", placeholder: "misal: Instagram, TikTok", value: "" },
              followerSaatIni: { label: "Follower Saat Ini", placeholder: "misal: 500", value: "" },
              targetFollower: { label: "Target Follower (30 hari)", placeholder: "misal: 1.000", value: "" },
              budget: { label: "Budget Iklan (jika ada)", placeholder: "misal: Rp 0, Rp 200.000", value: "" },
              waktuLuang: { label: "Waktu yang Bisa Dicurahkan", placeholder: "misal: 1 jam/hari, 3 jam/minggu", value: "" }
            },
            template: "Akun media sosial saya dengan detail berikut:\n- Akun: {akunMedsos}\n- Niche: {niche}\n- Platform: {platform}\n- Follower saat ini: {followerSaatIni}\n- Target follower 30 hari: {targetFollower}\n- Budget iklan: {budget}\n- Waktu yang bisa dicurahkan: {waktuLuang}\n\nBantu saya menyusun strategi growth 30 hari dengan format berikut:\n\n1. OPTIMASI PROFIL (checklist):\n   - Username yang mudah dicari\n   - Bio yang jelas (siapa, apa, untuk siapa, CTA)\n   - Foto profil profesional\n   - Highlight stories (minimal 3: Produk, Testimoni, FAQ)\n   - Link di bio (WhatsApp / linktree)\n\n2. STRATEGI KONTEN (untuk menarik follower baru):\n   - 3 jenis konten yang paling efektif untuk niche ini\n   - Format yang diprioritaskan (Reels/TikTok > Carousel > Static)\n   - Hook (kalimat pembuka) yang menarik perhatian\n   - CTA yang mendorong follow\n\n3. TEKNIK ENGAGEMENT (untuk meningkatkan interaksi):\n   - Cara merespons komentar (template respons)\n   - Strategi DM (welcome message, follow-up)\n   - Kolaborasi dengan akun sejenis (cara approach)\n   - Engagement dengan akun target (komentar bermakna)\n\n4. JADWAL POSTING:\n   - Hari dan jam optimal (berdasarkan niche)\n   - Frekuensi per minggu\n   - Rasio konten (edukasi : promo : engagement : behind the scene)\n\n5. TARGET MINGGUAN:\n   - Minggu 1: X follower (fokus optimasi profil)\n   - Minggu 2: X follower (fokus konten viral)\n   - Minggu 3: X follower (fokus engagement)\n   - Minggu 4: X follower (fokus konversi)\n\n6. METRIK YANG DIUKUR:\n   - Follower growth rate\n   - Engagement rate\n   - Reach per post\n   - Profile visits\n   - Website/DM clicks\n\n7. RED FLAGS (hal yang harus dihindari):\n   - Beli follower\n   - Follow-unfollow massal\n   - Konten yang tidak relevan\n   - Spam hashtag"
          },
          {
            type: "prompt",
            name: "Marketing Mix 4P",
            guide: "Susun marketing mix (Product, Price, Place, Promotion) yang lengkap dan terintegrasi untuk usahamu.",
            fields: {
              jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian", value: "" },
              produk: { label: "Produk/Layanan", placeholder: "misal: Paket Makan Siang Kantor", value: "" },
              pelanggan: { label: "Target Pelanggan", placeholder: "misal: Pekerja kantor", value: "" },
              area: { label: "Area / Lokasi", placeholder: "misal: Jakarta Selatan", value: "" },
              harga: { label: "Harga Jual per Unit", placeholder: "misal: Rp 25.000", value: "" },
              biaya: { label: "Perkiraan Biaya per Unit", placeholder: "misal: Rp 15.000", value: "" },
              saluran: { label: "Saluran Penjualan", placeholder: "misal: WhatsApp, Instagram, GoFood", value: "" },
              masalah: { label: "Masalah Pemasaran", placeholder: "misal: Kurang pelanggan, persaingan harga", value: "" }
            },
            template: "Bantu saya menyusun marketing mix untuk usaha {jenisUsaha} yang menjual {produk} kepada {pelanggan} di {area}.\nKondisi saat ini: harga jual {harga},\nperkiraan biaya per unit {biaya},\nsaluran penjualan {saluran},\ndan masalah pemasaran {masalah}.\n\nSusun marketing mix (4P) yang lengkap dan terintegrasi:\n\n1. PRODUCT (Produk):\n   - Fitur dan manfaat utama\n   - Kualitas dan standar\n   - Variasi / lini produk\n   - Packaging dan branding\n   - Diferensiasi dari pesaing\n\n2. PRICE (Harga):\n   - Analisis HPP dan margin\n   - Strategi penetapan harga (cost-plus / value-based / competitive)\n   - Skema diskon dan promo\n   - Kapan dan bagaimana menaikkan harga\n\n3. PLACE (Tempat/Distribusi):\n   - Evaluasi saluran penjualan saat ini\n   - Channel baru yang potensial\n   - Strategi omnichannel\n   - Manajemen stok dan logistik\n\n4. PROMOTION (Promosi):\n   - Pesan utama (value proposition)\n   - Alokasi budget per channel\n   - Kalender promosi 1 bulan\n   - Metrik keberhasilan\n\n5. INTEGRASI 4P:\n   - Bagaimana 4P saling mendukung\n   - Prioritas tindakan (apa yang dilakukan dulu)\n   - Rencana implementasi 30 hari\n\n6. EVALUASI:\n   - KPI yang harus dipantau\n   - Red flags yang harus dihindari\n   - Benchmark keberhasilan"
           },
           {
             type: "prompt",
             name: "Track Customer Experience",
             guide: "Kelola alur pesan, FAQ, dan respons komplain agar pelanggan kembali. Isi detail agar AI menghasilkan strategi customer experience yang komprehensif.",
             fields: {
               jenisUsaha: { label: "Jenis Usaha", placeholder: "misal: Katering Harian", value: "" },
               titikKontak: { label: "Titik Kontak Pelanggan", placeholder: "misal: WhatsApp, Instagram, telepon", value: "" },
               masalahUmum: { label: "Masalah yang Sering Muncul", placeholder: "misal: Pesanan terlambat, salah menu", value: "" },
               volumePelanggan: { label: "Jumlah Pelanggan per Hari", placeholder: "misal: 20-30 pelanggan", value: "" },
               waktuRespon: { label: "Waktu Respon Rata-rata", placeholder: "misal: 5 menit, 1 jam", value: "" }
             },
             template: "Usaha saya adalah {jenisUsaha}. Titik kontak dengan pelanggan: {titikKontak}. Masalah yang sering muncul: {masalahUmum}. Volume pelanggan per hari: {volumePelanggan}. Waktu respon rata-rata: {waktuRespon}.\n\nBantu saya menyusun strategi customer experience:\n\n1. PETA PERJALANAN PELANGGAN (Customer Journey Map):\n   - Tahap awareness (bagaimana pelanggan menemukan usaha)\n   - Tahap consideration (bagaimana pelanggan memutuskan beli)\n   - Tahap purchase (proses pemesanan)\n   - Tahap delivery (pengiriman/penyajian)\n   - Tahap post-purchase (follow-up dan retention)\n\n2. TEMPLATE RESPONS (untuk setiap titik kontak):\n   - Template sambutan (greeting)\n   - Template konfirmasi pesanan\n   - Template update status\n   - Template penanganan komplain\n   - Template follow-up\n\n3. FAQ (10 pertanyaan yang sering ditanyakan + jawaban):\n   - Pertanyaan tentang harga\n   - Pertanyaan tentang cara pesan\n   - Pertanyaan tentang pengiriman\n   - Pertanyaan tentang pembayaran\n   - Pertanyaan tentang garansi/retur\n\n4. SOP PENANGANAN KOMPLAIN:\n   - Langkah 1: Dengarkan dan akui\n   - Langkah 2: Minta maaf dan empati\n   - Langkah 3: Tawarkan solusi\n   - Langkah 4: Tindak lanjut\n   - Template respons untuk setiap jenis komplain\n\n5. STRATEGI FOLLOW-UP:\n   - Kapan follow-up (1 hari, 3 hari, 7 hari setelah pembelian)\n   - Template pesan follow-up\n   - Cara meminta review/testimoni\n   - Strategi loyalty (pelanggan kembali)\n\n6. METRIK CUSTOMER EXPERIENCE:\n   - Response time\n   - Customer satisfaction score (CSAT)\n   - Net Promoter Score (NPS)\n   - Repeat purchase rate\n   - Complaint resolution time"
           },
           {
             type: "link",
             title: "Pencatatan Keuangan Bisnis",
             desc: "Template spreadsheet pencatatan keuangan bisnis.",
            url: "https://drive.google.com/drive/folders/1A6A1wKKWqxHJWQbgyIcLrXthSemD-R7l?usp=drive_link",
            icon: "fa-solid fa-file-invoice-dollar"
          },
          {
            type: "link",
            title: "Template Desain Bisnis Canva",
            desc: "Kumpulan template desain bisnis siap edit di Canva.",
            url: "https://drive.google.com/drive/folders/120U5R7oGkdiF1ZQjVmdgY4ohjmCnpI_Z?usp=sharing",
            icon: "fa-solid fa-palette"
          }
        ],

        buildPrompt(pItem) {
          let text = pItem.template;
          for (let key in pItem.fields) {
            let val = pItem.fields[key].value.trim() !== '' ? pItem.fields[key].value : `[${pItem.fields[key].label}]`;
            text = text.replace(new RegExp(`{${key}}`, 'g'), val);
          }
          return text;
        },

        handleCopyPrompt(pItem, idx) {
          const text = this.buildPrompt(pItem);
          this.performCopy(text, idx);
          this.trackEvent('prompt_copied', { chapter: this.activeTab, prompt_name: pItem.name || pItem.title });
        },

        handlePremiumCopyPrompt(pItem, idx) {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar dulu untuk mengakses fitur Premium.');
            return;
          }
          if (!this.isEmailVerified()) {
            this.openAuthModal('member', null, 'Verifikasi email dulu untuk mengakses fitur Premium.');
            return;
          }
          if (!this.isPremium) {
            this.openAuthModal('payment');
            return;
          }
          const text = this.buildPrompt(pItem);
          this.performCopy(text, idx);
          this.trackEvent('prompt_copied', { chapter: 'premium', prompt_name: pItem.name });
        },

        performCopy(text, idx) {
          const setCopied = () => {
            this.copiedPromptIdx = idx;
            setTimeout(() => { this.copiedPromptIdx = null; }, 2000);
          };
          if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(setCopied).catch(() => {
              this.fallbackCopy(text, setCopied);
            });
          } else {
            this.fallbackCopy(text, setCopied);
          }
        },

        fallbackCopy(text, setCopied) {
          const textarea = document.createElement('textarea');
          textarea.value = text;
          textarea.style.position = 'fixed';
          textarea.style.opacity = '0';
          document.body.appendChild(textarea);
          textarea.select();
          try {
            if (document.execCommand('copy')) {
              setCopied();
            } else {
              alert('Gagal menyalin. Silakan salin manual dari preview.');
            }
          } catch (e) {
            alert('Gagal menyalin. Silakan salin manual dari preview.');
          }
          document.body.removeChild(textarea);
        },

        resetFields(pItem) {
          if (pItem.fields) {
            for (let key in pItem.fields) {
              pItem.fields[key].value = '';
              delete pItem.fields[key].__autoValue;
            }
          }
          if (pItem.result !== undefined) {
            pItem.result = null;
          }
          this.applyBusinessProfile();
        },

        calculateHPP(bItem) {
          const bahanBaku = parseFloat(bItem.fields.bahanBaku.value) || 0;
          const tenagaKerja = parseFloat(bItem.fields.tenagaKerja.value) || 0;
          const overhead = parseFloat(bItem.fields.overhead.value) || 0;
          const jumlahUnit = parseFloat(bItem.fields.jumlahUnit.value) || 0;
          const margin = parseFloat(bItem.fields.margin.value) || 0;

          if (jumlahUnit <= 0) {
            alert('Jumlah unit harus lebih dari 0');
            return;
          }

          const totalBiaya = bahanBaku + tenagaKerja + overhead;
          const hppPerUnit = totalBiaya / jumlahUnit;
          const hargaJual = hppPerUnit * (1 + margin / 100);
          const profitPerUnit = hargaJual - hppPerUnit;

          bItem.result = {
            totalBiaya: totalBiaya,
            hppPerUnit: hppPerUnit,
            hargaJual: hargaJual,
            profitPerUnit: profitPerUnit,
            marginPersen: margin
          };
        },

        handleBonusLinkClick(bItem) {
          window.open(bItem.url, '_blank');
          this.trackEvent('tool_clicked', { tab: 'bonus', tool_name: bItem.title });
        },

        handlePremiumLinkClick(pItem) {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar dulu untuk mengakses fitur Premium.');
            return;
          }
          if (!this.isEmailVerified()) {
            this.openAuthModal('member', null, 'Verifikasi email dulu untuk mengakses fitur Premium.');
            return;
          }
          if (!this.isPremium) {
            this.openAuthModal('payment');
            return;
          }
          window.open(pItem.url, '_blank');
          this.trackEvent('tool_clicked', { tab: 'premium', tool_name: pItem.title });
        },

        trackEvent(eventName, params) {
          if (typeof gtag === 'function') {
            gtag('event', eventName, params);
          }
        },

        // --- Accounting methods ---
        loadAccounting() {
          try {
            const data = localStorage.getItem('umkm_accounting');
            if (data) {
              const parsed = JSON.parse(data);
              this.accounting.transactions = parsed.transactions || [];
              this.accounting.nextId = parsed.nextId || 1;
            }
          } catch (e) {
            console.error('Failed to load accounting data:', e);
          }
        },

        saveAccounting() {
          try {
            localStorage.setItem('umkm_accounting', JSON.stringify({
              transactions: this.accounting.transactions,
              nextId: this.accounting.nextId
            }));
          } catch (e) {
            console.error('Failed to save accounting data:', e);
          }
        },

        addTransaction() {
          const keterangan = this.accounting.form.keterangan.trim();
          const debet = parseFloat(this.accounting.form.debet) || 0;
          const kredit = parseFloat(this.accounting.form.kredit) || 0;

          if (!keterangan) {
            alert('Keterangan harus diisi');
            return;
          }
          if (debet === 0 && kredit === 0) {
            alert('Isi debet atau kredit');
            return;
          }

          const lastSaldo = this.accounting.transactions.length > 0
            ? this.accounting.transactions[this.accounting.transactions.length - 1].saldo
            : 0;
          const newSaldo = lastSaldo + debet - kredit;

          this.accounting.transactions.push({
            id: this.accounting.nextId++,
            date: this.accounting.filterDate,
            keterangan: keterangan,
            debet: debet,
            kredit: kredit,
            saldo: newSaldo
          });

          this.accounting.form = { keterangan: '', debet: '', kredit: '' };
          this.saveAccounting();
        },

        deleteTransaction(id) {
          const idx = this.accounting.transactions.findIndex(t => t.id === id);
          if (idx === -1) return;
          this.accounting.transactions.splice(idx, 1);
          let saldo = 0;
          this.accounting.transactions.forEach(t => {
            saldo = saldo + t.debet - t.kredit;
            t.saldo = saldo;
          });
          this.saveAccounting();
        },

        getFilteredTransactions() {
          const mode = this.accounting.reportMode;
          let startDate, endDate;

          if (mode === 'daily') {
            startDate = this.accounting.filterDate;
            endDate = this.accounting.filterDate;
          } else if (mode === 'weekly') {
            const d = new Date(this.accounting.filterDate);
            const day = d.getDay();
            const diff = d.getDate() - day + (day === 0 ? -6 : 1);
            const monday = new Date(d.setDate(diff));
            startDate = monday.toISOString().split('T')[0];
            const sunday = new Date(monday);
            sunday.setDate(monday.getDate() + 6);
            endDate = sunday.toISOString().split('T')[0];
          } else if (mode === 'monthly') {
            const d = new Date(this.accounting.filterDate);
            const firstDay = new Date(d.getFullYear(), d.getMonth(), 1);
            const lastDay = new Date(d.getFullYear(), d.getMonth() + 1, 0);
            startDate = firstDay.toISOString().split('T')[0];
            endDate = lastDay.toISOString().split('T')[0];
          }

          return this.accounting.transactions.filter(t => t.date >= startDate && t.date <= endDate);
        },

        getReportSummary() {
          const filtered = this.getFilteredTransactions();
          let totalDebet = 0;
          let totalKredit = 0;
          filtered.forEach(t => {
            totalDebet += t.debet;
            totalKredit += t.kredit;
          });
          const saldoAkhir = filtered.length > 0 ? filtered[filtered.length - 1].saldo : 0;
          return { totalDebet, totalKredit, saldoAkhir, count: filtered.length };
        },

        formatRupiah(num) {
          return 'Rp ' + (num || 0).toLocaleString('id-ID');
        },

        exportToExcel() {
          if (typeof XLSX === 'undefined') {
            alert('Library Excel belum dimuat. Coba refresh halaman.');
            return;
          }
          const filtered = this.getFilteredTransactions();
          if (filtered.length === 0) {
            alert('Tidak ada data untuk diexport');
            return;
          }

          const wsData = [['No', 'Tanggal', 'Keterangan', 'Debet', 'Kredit', 'Saldo']];
          filtered.forEach((t, idx) => {
            wsData.push([idx + 1, t.date, t.keterangan, t.debet, t.kredit, t.saldo]);
          });

          const summary = this.getReportSummary();
          wsData.push([]);
          wsData.push(['', '', 'TOTAL', summary.totalDebet, summary.totalKredit, summary.saldoAkhir]);

          const ws = XLSX.utils.aoa_to_sheet(wsData);
          const wb = XLSX.utils.book_new();
          XLSX.utils.book_append_sheet(wb, ws, 'Catatan Keuangan');

          const fileName = 'catatan-keuangan-' + new Date().toISOString().split('T')[0] + '.xlsx';
          XLSX.writeFile(wb, fileName);
        },

        async activateCode() {
          if (!this.memberUser) {
            this.openAuthModal('member', 'register', 'Daftar dulu sebelum aktivasi kode Premium.');
            return;
          }
          if (!this.isEmailVerified()) {
            this.openAuthModal('member', null, 'Verifikasi email dulu sebelum aktivasi kode Premium.');
            return;
          }
          if (!window.AuthConfig || this.authLoading) return;
          this.authLoading = true;
          this.licenseError = '';
          this.licenseNotice = '';
          try {
            const user = await window.AuthConfig.activateCode(this.licenseInput.trim());
            this.memberUser = user;
            this.isPremium = user.plan === 'premium';
            this.licenseInput = '';
            this.licenseNotice = 'Selamat! Semua fitur Premium telah terbuka.';
            this.authModalTab = 'member';
            this.memberSubTab = 'summary';
            this.trackEvent('premium_unlocked', {});
          } catch (err) {
            this.licenseError = err.message || 'Kode aktivasi salah atau tidak valid.';
          } finally {
            this.authLoading = false;
          }
        }
      }
    }
  
