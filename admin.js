(function () {
  'use strict';

  function emptyPagination(perPage) {
    return { page: 1, perPage: perPage || 20, total: 0, totalPages: 1 };
  }

  function emptyBlogForm(type) {
    return {
      id: 0,
      slug: '',
      type: type === 'event' ? 'event' : 'artikel',
      label: type === 'event' ? 'Event' : '',
      title: '',
      excerpt: '',
      body: '',
      dateLabel: '',
      readTime: '',
      eventDate: '',
      eventLocation: '',
      icon: type === 'event' ? 'fa-solid fa-calendar-days' : 'fa-solid fa-newspaper',
      coverImage: '',
      status: 'draft',
      isFeatured: false
    };
  }

  window.adminData = function () {
    return {
      initializing: true,
      adminUser: null,
      loginForm: { email: '', password: '' },
      loginLoading: false,
      loginError: '',
      activeSection: 'overview',
      sidebarOpen: false,

      toastShow: false,
      toastMessage: '',
      toastType: 'success',
      toastTimer: null,

      overview: null,
      overviewLoading: false,

      usersState: {
        items: [],
        pagination: emptyPagination(20),
        filters: { q: '', plan: '', verified: '', status: '', role: '' },
        loading: false
      },
      userDetail: null,
      userDetailOpen: false,
      userDetailLoading: false,
      userActionLoading: false,

      blogState: {
        items: [],
        pagination: emptyPagination(20),
        filters: { q: '', type: '', status: '' },
        loading: false
      },
      blogModalOpen: false,
      blogForm: emptyBlogForm('artikel'),
      blogSaving: false,
      blogError: '',

      leadsState: {
        items: [],
        pagination: emptyPagination(20),
        filters: { q: '' },
        stats: { total: 0, today: 0, last7: 0 },
        selectedIds: [],
        loading: false
      },

      ads: [],
      adsLoading: false,
      adSaving: {},

      premiumData: {
        premiumUsers: [],
        codes: [],
        fallbackCode: '',
        redemptions: []
      },
      premiumLoading: false,
      codeModalOpen: false,
      codeForm: { id: 0, code: '', label: '', maxUses: 0, active: true, expiresAt: '' },
      codeSaving: false,
      codeError: '',

      affiliateData: {
        summary: { clicks: 0, signups: 0, premiumReferrals: 0, commissionRate: 0, commissionEarned: 0, commissionPaid: 0, commissionOutstanding: 0 },
        affiliates: [],
        payouts: []
      },
      affiliateFilters: { q: '' },
      affiliateLoading: false,
      affiliateDetail: null,
      affiliateDetailOpen: false,
      affiliateDetailLoading: false,
      payoutModalOpen: false,
      payoutForm: { affiliateId: 0, referredUserId: 0, referredName: '', amount: 0, action: 'mark_paid', note: '' },
      payoutSaving: false,
      payoutError: '',

      aiData: {
        stats: { totalCalls: 0, calls7: 0, calls30: 0, maxPerHour: 0, providers: [], providerUsage: [], topUsers: [] },
        items: [],
        pagination: emptyPagination(20)
      },
      aiFilters: { q: '', provider: '' },
      aiLoading: false,
      aiDetail: null,
      aiDetailOpen: false,
      aiDetailLoading: false,

      settingsData: null,
      profileForm: { name: '' },
      emailForm: { email: '', currentPassword: '' },
      passwordForm: { currentPassword: '', newPassword: '', confirmPassword: '' },
      settingsLoading: false,
      profileSaving: false,
      emailSaving: false,
      passwordSaving: false,
      settingsError: '',

      auditState: {
        items: [],
        pagination: emptyPagination(25),
        filters: { q: '', action: '' },
        actions: [],
        loading: false
      },

      paymentsState: {
        items: [],
        pagination: emptyPagination(20),
        filters: { q: '', status: '' },
        stats: { total: 0, pending: 0, paid: 0, expired: 0, revenue: 0, fees: 0, configured: false, provider: 'lynk', providerLabel: 'Lynk.id', environment: 'production', configMessage: '' },
        loading: false
      },
      paymentDetail: null,
      paymentDetailOpen: false,
      paymentDetailLoading: false,
      paymentRefreshing: false,

      async initAdmin() {
        this.initializing = true;
        try {
          const data = await window.AdminConfig.me();
          if (data.authenticated && data.admin) {
            this.adminUser = data.admin;
            await this.loadOverview();
          } else {
            this.adminUser = null;
          }
        } catch (err) {
          this.loginError = err.message || 'Gagal memuat sesi admin.';
        } finally {
          this.initializing = false;
        }
      },

      async handleLogin() {
        if (this.loginLoading) return;
        this.loginError = '';
        if (!this.loginForm.email || !this.loginForm.password) {
          this.loginError = 'Email dan password admin wajib diisi.';
          return;
        }
        this.loginLoading = true;
        try {
          const data = await window.AdminConfig.login({
            email: this.loginForm.email,
            password: this.loginForm.password
          });
          this.adminUser = data.admin;
          this.loginForm.password = '';
          this.loginError = '';
          this.activeSection = 'overview';
          await this.loadOverview();
          this.showToast('Selamat datang, ' + this.adminUser.name + '.');
        } catch (err) {
          this.loginError = err.message || 'Login admin gagal.';
        } finally {
          this.loginLoading = false;
        }
      },

      async handleLogout() {
        try {
          await window.AdminConfig.logout();
        } catch (err) {}
        this.adminUser = null;
        this.sidebarOpen = false;
        this.activeSection = 'overview';
        this.overview = null;
        this.loginError = '';
        this.passwordForm = { currentPassword: '', newPassword: '', confirmPassword: '' };
      },

      handleUnauthorized(err) {
        if (err && err.status === 401 && err.code === 'admin_required') {
          this.adminUser = null;
          this.sidebarOpen = false;
          this.loginError = 'Sesi admin berakhir. Silakan masuk kembali.';
          return true;
        }
        return false;
      },

      handleError(err, fallback) {
        if (this.handleUnauthorized(err)) return;
        this.showToast((err && err.message) || fallback || 'Terjadi kesalahan.', 'error');
      },

      showToast(message, type) {
        this.toastMessage = message || '';
        this.toastType = type || 'success';
        this.toastShow = true;
        if (this.toastTimer) clearTimeout(this.toastTimer);
        this.toastTimer = setTimeout(() => {
          this.toastShow = false;
        }, 3800);
      },

      sectionTitle() {
        const titles = {
          overview: 'Ringkasan',
          users: 'Pengguna',
          blog: 'Blog & Event',
          leads: 'Lead Magnet',
          ads: 'Ruang Iklan',
          premium: 'Premium & Kode Aktivasi',
          payments: 'Pembayaran',
          affiliate: 'Afiliasi',
          ai: 'AI Monitor',
          settings: 'Pengaturan',
          audit: 'Audit Log'
        };
        return titles[this.activeSection] || 'Admin';
      },

      isSectionLoading() {
        if (this.activeSection === 'overview') return this.overviewLoading;
        if (this.activeSection === 'users') return this.usersState.loading;
        if (this.activeSection === 'blog') return this.blogState.loading;
        if (this.activeSection === 'leads') return this.leadsState.loading;
        if (this.activeSection === 'ads') return this.adsLoading;
        if (this.activeSection === 'premium') return this.premiumLoading;
        if (this.activeSection === 'payments') return this.paymentsState.loading;
        if (this.activeSection === 'affiliate') return this.affiliateLoading;
        if (this.activeSection === 'ai') return this.aiLoading;
        if (this.activeSection === 'settings') return this.settingsLoading;
        if (this.activeSection === 'audit') return this.auditState.loading;
        return false;
      },

      setSection(section) {
        this.activeSection = section;
        this.sidebarOpen = false;
        this.loadSection();
      },

      loadSection() {
        switch (this.activeSection) {
          case 'users': return this.loadUsers();
          case 'blog': return this.loadBlog();
          case 'leads': return this.loadLeads();
          case 'ads': return this.loadAds();
          case 'premium': return this.loadPremium();
          case 'payments': return this.loadPayments();
          case 'affiliate': return this.loadAffiliate();
          case 'ai': return this.loadAi();
          case 'settings': return this.loadSettings();
          case 'audit': return this.loadAudit();
          default: return this.loadOverview();
        }
      },

      async loadOverview() {
        this.overviewLoading = true;
        try {
          this.overview = await window.AdminConfig.dashboard();
        } catch (err) {
          this.handleError(err, 'Gagal memuat ringkasan.');
        } finally {
          this.overviewLoading = false;
        }
      },

      formatDateTime(value) {
        if (!value) return '-';
        const d = new Date(String(value).replace(' ', 'T'));
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
      },

      formatDate(value) {
        if (!value) return '-';
        const d = new Date(String(value).replace(' ', 'T'));
        if (isNaN(d.getTime())) return String(value);
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
      },

      formatRupiah(value) {
        return 'Rp ' + (Number(value) || 0).toLocaleString('id-ID');
      },

      avatarInitials(name) {
        const parts = String(name || 'A').trim().split(/\s+/).filter(Boolean);
        if (!parts.length) return 'A';
        return parts.slice(0, 2).map(p => p[0].toUpperCase()).join('');
      },

      signupMax() {
        if (!this.overview || !Array.isArray(this.overview.signupSeries)) return 1;
        return Math.max(1, ...this.overview.signupSeries.map(item => Number(item.count) || 0));
      },

      signupBarHeight(count) {
        return Math.max(4, Math.round(((Number(count) || 0) / this.signupMax()) * 100));
      },

      planPercent(planKey) {
        const breakdown = this.overview && this.overview.planBreakdown ? this.overview.planBreakdown : { free: 0, premium: 0 };
        const total = (Number(breakdown.free) || 0) + (Number(breakdown.premium) || 0);
        if (!total) return 0;
        return Math.round(((Number(breakdown[planKey]) || 0) / total) * 100);
      },

      exportUrl(type) {
        return window.AdminConfig.exportUrl(type);
      },

      async loadUsers(page) {
        this.usersState.loading = true;
        try {
          const filters = this.usersState.filters;
          const data = await window.AdminConfig.users({
            page: page || this.usersState.pagination.page,
            perPage: this.usersState.pagination.perPage,
            q: filters.q,
            plan: filters.plan,
            verified: filters.verified,
            status: filters.status,
            role: filters.role
          });
          this.usersState.items = data.items || [];
          this.usersState.pagination = data.pagination || emptyPagination(20);
        } catch (err) {
          this.handleError(err, 'Gagal memuat pengguna.');
        } finally {
          this.usersState.loading = false;
        }
      },

      resetUserFilters() {
        this.usersState.filters = { q: '', plan: '', verified: '', status: '', role: '' };
        this.loadUsers(1);
      },

      async openUserDetail(id) {
        this.userDetailOpen = true;
        this.userDetail = null;
        this.userDetailLoading = true;
        try {
          this.userDetail = await window.AdminConfig.userDetail(id);
        } catch (err) {
          this.userDetailOpen = false;
          this.handleError(err, 'Gagal memuat detail pengguna.');
        } finally {
          this.userDetailLoading = false;
        }
      },

      closeUserDetail() {
        this.userDetailOpen = false;
        this.userDetail = null;
      },

      async runUserAction(action, extra) {
        if (this.userActionLoading || !this.userDetail || !this.userDetail.user) return;
        const targetId = this.userDetail.user.id;
        const payloadExtra = extra || {};
        const confirmMessages = {
          unverify_email: 'Cabut status verifikasi email pengguna ini?',
          set_plan: 'Ubah paket pengguna menjadi ' + (payloadExtra.plan || '') + '?',
          suspend: 'Tangguhkan akun pengguna ini? Pengguna tidak dapat masuk sampai diaktifkan kembali.',
          reset_data: 'Kosongkan diagnosis dan seluruh progres roadmap pengguna ini?',
          send_password_reset: 'Kirim link reset password ke email pengguna ini?',
          set_role: 'Ubah role pengguna menjadi ' + (payloadExtra.role || '') + '?'
        };
        if (confirmMessages[action] && !window.confirm(confirmMessages[action])) return;
        this.userActionLoading = true;
        try {
          const res = await window.AdminConfig.userAction(Object.assign({ id: targetId, action: action }, payloadExtra));
          let message = res.message || 'Aksi berhasil.';
          if (action === 'send_password_reset' && res.mailMode === 'log') {
            message += ' (mode log: link ada di api/mail.log)';
          }
          this.showToast(message);
          await this.openUserDetail(targetId);
          await this.loadUsers(this.usersState.pagination.page);
        } catch (err) {
          this.handleError(err, 'Aksi pengguna gagal.');
        } finally {
          this.userActionLoading = false;
        }
      },

      async loadBlog(page) {
        this.blogState.loading = true;
        try {
          const filters = this.blogState.filters;
          const data = await window.AdminConfig.blogList({
            page: page || this.blogState.pagination.page,
            perPage: this.blogState.pagination.perPage,
            q: filters.q,
            type: filters.type,
            status: filters.status
          });
          this.blogState.items = data.items || [];
          this.blogState.pagination = data.pagination || emptyPagination(20);
        } catch (err) {
          this.handleError(err, 'Gagal memuat konten blog.');
        } finally {
          this.blogState.loading = false;
        }
      },

      resetBlogFilters() {
        this.blogState.filters = { q: '', type: '', status: '' };
        this.loadBlog(1);
      },

      newBlogPost(type) {
        this.blogForm = emptyBlogForm(type || 'artikel');
        this.blogError = '';
        this.blogModalOpen = true;
      },

      async editBlogPost(id) {
        this.blogError = '';
        this.blogSaving = true;
        try {
          const data = await window.AdminConfig.blogDetail(id);
          const post = data.post;
          this.blogForm = {
            id: post.id,
            slug: post.slug,
            type: post.type,
            label: post.label || '',
            title: post.title,
            excerpt: post.excerpt || '',
            body: post.body || '',
            dateLabel: post.dateLabel || '',
            readTime: post.readTime || '',
            eventDate: post.eventDate || '',
            eventLocation: post.eventLocation || '',
            icon: post.icon || 'fa-solid fa-newspaper',
            coverImage: post.coverImage || '',
            status: post.status,
            isFeatured: !!post.isFeatured
          };
          this.blogModalOpen = true;
        } catch (err) {
          this.handleError(err, 'Gagal memuat konten blog.');
        } finally {
          this.blogSaving = false;
        }
      },

      closeBlogModal() {
        this.blogModalOpen = false;
        this.blogError = '';
      },

      async saveBlogPost() {
        if (this.blogSaving) return;
        this.blogError = '';
        if (String(this.blogForm.title || '').trim().length < 3) {
          this.blogError = 'Judul minimal 3 karakter.';
          return;
        }
        this.blogSaving = true;
        try {
          const res = await window.AdminConfig.blogSave(Object.assign({ action: 'save' }, this.blogForm));
          this.blogModalOpen = false;
          this.showToast(res.message || 'Konten blog disimpan.');
          await this.loadBlog(this.blogState.pagination.page);
        } catch (err) {
          this.blogError = err.message || 'Gagal menyimpan konten blog.';
        } finally {
          this.blogSaving = false;
        }
      },

      async deleteBlogPost(item) {
        if (!window.confirm('Hapus konten "' + item.title + '"? Tindakan ini tidak dapat dibatalkan.')) return;
        try {
          const res = await window.AdminConfig.blogDelete(item.id);
          this.showToast(res.message || 'Konten blog dihapus.');
          if (this.blogModalOpen && Number(this.blogForm.id) === Number(item.id)) {
            this.blogModalOpen = false;
          }
          const nextPage = this.blogState.items.length === 1 && this.blogState.pagination.page > 1 ? this.blogState.pagination.page - 1 : this.blogState.pagination.page;
          await this.loadBlog(nextPage);
        } catch (err) {
          this.handleError(err, 'Gagal menghapus konten blog.');
        }
      },

      async loadLeads(page) {
        this.leadsState.loading = true;
        try {
          const data = await window.AdminConfig.leads({
            page: page || this.leadsState.pagination.page,
            perPage: this.leadsState.pagination.perPage,
            q: this.leadsState.filters.q
          });
          this.leadsState.items = data.items || [];
          this.leadsState.pagination = data.pagination || emptyPagination(20);
          this.leadsState.stats = data.stats || { total: 0, today: 0, last7: 0 };
          this.leadsState.selectedIds = [];
        } catch (err) {
          this.handleError(err, 'Gagal memuat lead magnet.');
        } finally {
          this.leadsState.loading = false;
        }
      },

      toggleLead(id) {
        const idx = this.leadsState.selectedIds.indexOf(id);
        if (idx > -1) {
          this.leadsState.selectedIds.splice(idx, 1);
        } else {
          this.leadsState.selectedIds.push(id);
        }
      },

      async deleteLead(item) {
        if (!window.confirm('Hapus lead ' + item.email + '?')) return;
        try {
          const res = await window.AdminConfig.leadDelete({ id: item.id });
          this.showToast(res.message || 'Lead dihapus.');
          const nextPage = this.leadsState.items.length === 1 && this.leadsState.pagination.page > 1 ? this.leadsState.pagination.page - 1 : this.leadsState.pagination.page;
          await this.loadLeads(nextPage);
        } catch (err) {
          this.handleError(err, 'Gagal menghapus lead.');
        }
      },

      async deleteSelectedLeads() {
        if (!this.leadsState.selectedIds.length) return;
        if (!window.confirm('Hapus ' + this.leadsState.selectedIds.length + ' lead terpilih?')) return;
        try {
          const res = await window.AdminConfig.leadDelete({ ids: this.leadsState.selectedIds.slice() });
          this.showToast(res.message || 'Lead terpilih dihapus.');
          await this.loadLeads(1);
        } catch (err) {
          this.handleError(err, 'Gagal menghapus lead terpilih.');
        }
      },

      async loadAds() {
        this.adsLoading = true;
        try {
          const data = await window.AdminConfig.ads();
          this.ads = data.slots || [];
        } catch (err) {
          this.handleError(err, 'Gagal memuat slot iklan.');
        } finally {
          this.adsLoading = false;
        }
      },

      async saveAd(slot) {
        if (this.adSaving[slot.slotKey]) return;
        this.adSaving = Object.assign({}, this.adSaving, { [slot.slotKey]: true });
        try {
          const res = await window.AdminConfig.adSave({
            slotKey: slot.slotKey,
            label: slot.label,
            description: slot.description,
            imageUrl: slot.imageUrl,
            linkUrl: slot.linkUrl,
            htmlCode: slot.htmlCode,
            enabled: !!slot.enabled
          });
          const idx = this.ads.findIndex(item => item.slotKey === slot.slotKey);
          if (idx > -1 && res.slot) {
            this.ads.splice(idx, 1, res.slot);
          }
          this.showToast(res.message || 'Slot iklan disimpan.');
        } catch (err) {
          this.handleError(err, 'Gagal menyimpan slot iklan.');
        } finally {
          this.adSaving = Object.assign({}, this.adSaving, { [slot.slotKey]: false });
        }
      },

      async loadPremium() {
        this.premiumLoading = true;
        try {
          this.premiumData = await window.AdminConfig.premium();
        } catch (err) {
          this.handleError(err, 'Gagal memuat data premium.');
        } finally {
          this.premiumLoading = false;
        }
      },

      openCodeModal(code) {
        this.codeError = '';
        if (code) {
          this.codeForm = {
            id: code.id,
            code: code.code,
            label: code.label || '',
            maxUses: code.maxUses,
            active: !!code.active,
            expiresAt: code.expiresAt ? String(code.expiresAt).replace(' ', 'T').slice(0, 16) : ''
          };
        } else {
          this.codeForm = { id: 0, code: '', label: '', maxUses: 0, active: true, expiresAt: '' };
        }
        this.codeModalOpen = true;
      },

      closeCodeModal() {
        this.codeModalOpen = false;
        this.codeError = '';
      },

      async saveCode() {
        if (this.codeSaving) return;
        this.codeError = '';
        this.codeSaving = true;
        try {
          const res = await window.AdminConfig.premiumAction(Object.assign({ action: 'save_code' }, this.codeForm, {
            maxUses: Number(this.codeForm.maxUses) || 0
          }));
          this.codeModalOpen = false;
          this.showToast(res.message || 'Kode aktivasi disimpan.');
          await this.loadPremium();
        } catch (err) {
          this.codeError = err.message || 'Gagal menyimpan kode aktivasi.';
        } finally {
          this.codeSaving = false;
        }
      },

      async toggleCode(code) {
        try {
          const res = await window.AdminConfig.premiumAction({ action: 'toggle_code', id: code.id, active: !code.active });
          this.showToast(res.message || 'Status kode diperbarui.');
          await this.loadPremium();
        } catch (err) {
          this.handleError(err, 'Gagal mengubah status kode.');
        }
      },

      async deleteCode(code) {
        if (!window.confirm('Hapus kode aktivasi ' + code.code + '? Riwayat redeem tetap tersimpan tanpa tautan kode.')) return;
        try {
          const res = await window.AdminConfig.premiumAction({ action: 'delete_code', id: code.id });
          this.showToast(res.message || 'Kode aktivasi dihapus.');
          await this.loadPremium();
        } catch (err) {
          this.handleError(err, 'Gagal menghapus kode aktivasi.');
        }
      },

      async loadAffiliate() {
        this.affiliateLoading = true;
        try {
          this.affiliateData = await window.AdminConfig.affiliate({ q: this.affiliateFilters.q });
        } catch (err) {
          this.handleError(err, 'Gagal memuat data afiliasi.');
        } finally {
          this.affiliateLoading = false;
        }
      },

      resetAffiliateFilters() {
        this.affiliateFilters.q = '';
        this.loadAffiliate();
      },

      async openAffiliateDetail(id) {
        this.affiliateDetailOpen = true;
        this.affiliateDetail = null;
        this.affiliateDetailLoading = true;
        try {
          this.affiliateDetail = await window.AdminConfig.affiliateDetail(id);
        } catch (err) {
          this.affiliateDetailOpen = false;
          this.handleError(err, 'Gagal memuat detail afiliasi.');
        } finally {
          this.affiliateDetailLoading = false;
        }
      },

      closeAffiliateDetail() {
        this.affiliateDetailOpen = false;
        this.affiliateDetail = null;
      },

      openPayoutModal(affiliate, referral, action) {
        this.payoutError = '';
        this.payoutForm = {
          affiliateId: affiliate.id,
          referredUserId: referral.id,
          referredName: referral.name + ' (' + referral.email + ')',
          amount: referral.commissionAmount || this.affiliateData.summary.commissionRate || 0,
          action: action,
          note: referral.note || ''
        };
        this.payoutModalOpen = true;
      },

      closePayoutModal() {
        this.payoutModalOpen = false;
        this.payoutError = '';
      },

      async submitPayout() {
        if (this.payoutSaving) return;
        this.payoutError = '';
        this.payoutSaving = true;
        try {
          const res = await window.AdminConfig.affiliateAction({
            action: this.payoutForm.action,
            referredUserId: this.payoutForm.referredUserId,
            note: this.payoutForm.note
          });
          this.payoutModalOpen = false;
          this.showToast(res.message || 'Status payout diperbarui.');
          const affiliateId = this.payoutForm.affiliateId;
          await this.loadAffiliate();
          if (this.affiliateDetailOpen && affiliateId) {
            await this.openAffiliateDetail(affiliateId);
          }
        } catch (err) {
          this.payoutError = err.message || 'Gagal memperbarui payout.';
        } finally {
          this.payoutSaving = false;
        }
      },

      async loadAi(page) {
        this.aiLoading = true;
        try {
          const data = await window.AdminConfig.ai({
            page: page || this.aiData.pagination.page,
            perPage: this.aiData.pagination.perPage,
            q: this.aiFilters.q,
            provider: this.aiFilters.provider
          });
          this.aiData.stats = data.stats || this.aiData.stats;
          this.aiData.items = data.items || [];
          this.aiData.pagination = data.pagination || emptyPagination(20);
        } catch (err) {
          this.handleError(err, 'Gagal memuat data AI.');
        } finally {
          this.aiLoading = false;
        }
      },

      resetAiFilters() {
        this.aiFilters = { q: '', provider: '' };
        this.loadAi(1);
      },

      async openAiDetail(id) {
        this.aiDetailOpen = true;
        this.aiDetail = null;
        this.aiDetailLoading = true;
        try {
          const data = await window.AdminConfig.aiDetail(id);
          this.aiDetail = data.item;
        } catch (err) {
          this.aiDetailOpen = false;
          this.handleError(err, 'Gagal memuat riwayat AI.');
        } finally {
          this.aiDetailLoading = false;
        }
      },

      closeAiDetail() {
        this.aiDetailOpen = false;
        this.aiDetail = null;
      },

      async loadSettings() {
        this.settingsLoading = true;
        this.settingsError = '';
        try {
          const data = await window.AdminConfig.settings();
          this.settingsData = data;
          if (data.admin) {
            this.adminUser = Object.assign({}, this.adminUser || {}, data.admin);
            this.profileForm.name = data.admin.name || '';
          }
        } catch (err) {
          this.settingsError = err.message || 'Gagal memuat pengaturan.';
        } finally {
          this.settingsLoading = false;
        }
      },

      async saveAdminProfile() {
        if (this.profileSaving) return;
        this.settingsError = '';
        if (String(this.profileForm.name || '').trim().length < 2) {
          this.settingsError = 'Nama admin minimal 2 karakter.';
          return;
        }
        this.profileSaving = true;
        try {
          const res = await window.AdminConfig.settingsAction({ action: 'profile', name: this.profileForm.name });
          if (res.admin) {
            this.adminUser = Object.assign({}, this.adminUser || {}, res.admin);
          }
          this.showToast(res.message || 'Profil admin diperbarui.');
          await this.loadSettings();
        } catch (err) {
          this.settingsError = err.message || 'Gagal memperbarui profil admin.';
        } finally {
          this.profileSaving = false;
        }
      },

      async changeAdminEmail() {
        if (this.emailSaving) return;
        this.settingsError = '';
        const email = String(this.emailForm.email || '').trim().toLowerCase();
        const currentPassword = String(this.emailForm.currentPassword || '');
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
          this.settingsError = 'Masukkan alamat email baru yang valid.';
          return;
        }
        if (!currentPassword) {
          this.settingsError = 'Masukkan password saat ini untuk mengonfirmasi perubahan email.';
          return;
        }
        this.emailSaving = true;
        try {
          const res = await window.AdminConfig.settingsAction({
            action: 'change_email',
            email: email,
            currentPassword: currentPassword
          });
          if (res.admin) {
            this.adminUser = Object.assign({}, this.adminUser || {}, res.admin);
          }
          this.emailForm = { email: '', currentPassword: '' };
          this.showToast(res.message || 'Email admin berhasil diubah.');
          await this.loadSettings();
        } catch (err) {
          this.settingsError = err.message || 'Gagal mengubah email admin.';
        } finally {
          this.emailSaving = false;
        }
      },

      async changeAdminPassword() {
        if (this.passwordSaving) return;
        this.settingsError = '';
        if (!this.passwordForm.currentPassword || !this.passwordForm.newPassword) {
          this.settingsError = 'Password saat ini dan password baru wajib diisi.';
          return;
        }
        if (this.passwordForm.newPassword.length < 8) {
          this.settingsError = 'Password baru minimal 8 karakter.';
          return;
        }
        if (this.passwordForm.newPassword !== this.passwordForm.confirmPassword) {
          this.settingsError = 'Konfirmasi password baru tidak sama.';
          return;
        }
        this.passwordSaving = true;
        try {
          const res = await window.AdminConfig.settingsAction({
            action: 'change_password',
            currentPassword: this.passwordForm.currentPassword,
            newPassword: this.passwordForm.newPassword
          });
          this.passwordForm = { currentPassword: '', newPassword: '', confirmPassword: '' };
          this.showToast(res.message || 'Password admin berhasil diubah.');
        } catch (err) {
          this.settingsError = err.message || 'Gagal mengubah password admin.';
        } finally {
          this.passwordSaving = false;
        }
      },

      async loadAudit(page) {
        this.auditState.loading = true;
        try {
          const data = await window.AdminConfig.audit({
            page: page || this.auditState.pagination.page,
            perPage: this.auditState.pagination.perPage,
            q: this.auditState.filters.q,
            action: this.auditState.filters.action
          });
          this.auditState.items = data.items || [];
          this.auditState.pagination = data.pagination || emptyPagination(25);
          this.auditState.actions = data.actions || [];
        } catch (err) {
          this.handleError(err, 'Gagal memuat audit log.');
        } finally {
          this.auditState.loading = false;
        }
      },

      resetAuditFilters() {
        this.auditState.filters = { q: '', action: '' };
        this.loadAudit(1);
      },

      async loadPayments(page) {
        this.paymentsState.loading = true;
        try {
          const data = await window.AdminConfig.payments({
            page: page || this.paymentsState.pagination.page,
            perPage: this.paymentsState.pagination.perPage,
            q: this.paymentsState.filters.q,
            status: this.paymentsState.filters.status
          });
          this.paymentsState.items = data.items || [];
          this.paymentsState.pagination = data.pagination || emptyPagination(20);
          this.paymentsState.stats = data.stats || this.paymentsState.stats;
        } catch (err) {
          this.handleError(err, 'Gagal memuat transaksi pembayaran.');
        } finally {
          this.paymentsState.loading = false;
        }
      },

      resetPaymentFilters() {
        this.paymentsState.filters = { q: '', status: '' };
        this.loadPayments(1);
      },

      async openPaymentDetail(id) {
        this.paymentDetailOpen = true;
        this.paymentDetail = null;
        this.paymentDetailLoading = true;
        try {
          const data = await window.AdminConfig.paymentDetail(id);
          this.paymentDetail = data;
        } catch (err) {
          this.paymentDetailOpen = false;
          this.handleError(err, 'Gagal memuat detail pembayaran.');
        } finally {
          this.paymentDetailLoading = false;
        }
      },

      closePaymentDetail() {
        this.paymentDetailOpen = false;
        this.paymentDetail = null;
      },

      async refreshPaymentStatus(id) {
        if (this.paymentRefreshing) return;
        this.paymentRefreshing = true;
        try {
          const res = await window.AdminConfig.paymentRefresh(id);
          if (res.transaction) {
            this.paymentDetail = { ok: true, transaction: res.transaction };
          }
          this.showToast(res.message || 'Status pembayaran diperbarui.');
          await this.loadPayments(this.paymentsState.pagination.page);
        } catch (err) {
          this.handleError(err, 'Gagal mengecek status pembayaran.');
        } finally {
          this.paymentRefreshing = false;
        }
      }
    };
  };
})();
