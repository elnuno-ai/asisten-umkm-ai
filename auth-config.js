(function (global) {
  'use strict';

  var STORAGE_KEYS = {
    session: 'umkm_ai_session',
    affiliateRef: 'affiliate_ref',
    affiliateTracked: 'umkm_affiliate_tracked',
    profile: 'umkm_business_profile',
    diagnosis: 'umkm_diagnosis',
    progress: 'umkm_roadmap_progress'
  };
  var configuredApiBase = (global.BISNISASISTEN_CONFIG && global.BISNISASISTEN_CONFIG.apiBaseUrl) || 'api/';
  var API_BASE = configuredApiBase.slice(-1) === '/' ? configuredApiBase : (configuredApiBase + '/');

  function safeGet(key) {
    try {
      return localStorage.getItem(key);
    } catch (e) {
      return null;
    }
  }

  function safeSet(key, value) {
    try {
      localStorage.setItem(key, value);
    } catch (e) {}
  }

  function safeRemove(key) {
    try {
      localStorage.removeItem(key);
    } catch (e) {}
  }

  function readJSON(key) {
    try {
      var raw = safeGet(key);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function writeJSON(key, value) {
    safeSet(key, JSON.stringify(value));
  }

  function apiRequest(endpoint, options) {
    options = options || {};
    var fetchOptions = {
      method: options.method || 'GET',
      headers: { Accept: 'application/json' },
      credentials: 'include'
    };
    if (options.body !== undefined) {
      fetchOptions.headers['Content-Type'] = 'application/json';
      fetchOptions.body = JSON.stringify(options.body);
    }

    var request;
    try {
      request = fetch(API_BASE + endpoint, fetchOptions);
    } catch (e) {
      request = Promise.reject(e);
    }

    return request.catch(function () {
      var err = new Error('Tidak dapat terhubung ke server API. Pastikan PHP & MySQL aktif (XAMPP lokal atau subdomain API produksi).');
      err.status = 0;
      throw err;
    }).then(function (response) {
      return response.text().then(function (text) {
        var data = {};
        var validJson = false;
        var trimmed = String(text || '').trim();
        if (trimmed !== '' && trimmed.charAt(0) !== '<') {
          try {
            data = JSON.parse(trimmed);
            validJson = true;
          } catch (e) {
            var start = trimmed.indexOf('{');
            var end = trimmed.lastIndexOf('}');
            if (start !== -1 && end > start) {
              try {
                data = JSON.parse(trimmed.slice(start, end + 1));
                validJson = true;
              } catch (e2) {}
            }
          }
        }
        if (!response.ok || data.ok === false || !validJson) {
          var message = '';
          if (validJson && data && data.error) {
            message = String(data.error);
          } else if (response.status === 405 && (!validJson || !data.error)) {
            message = 'Permintaan gagal (405). Pastikan server API PHP aktif (XAMPP di http://localhost/bisnisasisten/ atau subdomain API produksi), bukan hosting statis/Live Server.';
          } else if (!validJson) {
            if (trimmed.toLowerCase().indexOf('<?php') !== -1) {
              message = 'Respons bukan API (HTTP ' + response.status + '): server mengirim kode PHP, bukan JSON. Pastikan API PHP/MySQL aktif di subdomain API atau XAMPP lokal, jangan lewat Live Server/static/file://, lalu hard refresh.';
            } else if (trimmed.charAt(0) === '<') {
              message = 'Respons bukan API (HTTP ' + response.status + '): server mengirim halaman HTML, bukan JSON. Pastikan API mengarah ke server PHP/MySQL (subdomain API atau XAMPP lokal), bukan hosting statis/Live Server, lalu hard refresh.';
            } else {
              message = 'Respons server tidak valid (HTTP ' + response.status + '). Server tidak mengembalikan JSON API. Pastikan API PHP/MySQL aktif di subdomain API atau XAMPP lokal.';
            }
          } else {
            message = 'Permintaan gagal (' + response.status + ').';
          }
          var apiError = new Error(message);
          apiError.status = response.status;
          apiError.code = (data && data.code) ? data.code : (!validJson ? 'invalid_api_response' : '');
          throw apiError;
        }
        return data;
      });
    });
  }

  function captureAffiliateRef() {
    try {
      var params = new URLSearchParams(window.location.search);
      var ref = (params.get('ref') || '').trim();
      if (ref) {
        safeSet(STORAGE_KEYS.affiliateRef, ref.toUpperCase());
        return ref.toUpperCase();
      }
    } catch (e) {}
    return getAffiliateRef();
  }

  function getAffiliateRef() {
    return (safeGet(STORAGE_KEYS.affiliateRef) || '').toUpperCase();
  }

  function trackRefIfNeeded() {
    var currentRef = '';
    try {
      currentRef = (new URLSearchParams(window.location.search).get('ref') || '').trim().toUpperCase();
    } catch (e) {}
    if (!currentRef || safeGet(STORAGE_KEYS.affiliateTracked) === currentRef) {
      return Promise.resolve(false);
    }
    return apiRequest('ref.php', { method: 'POST', body: { ref: currentRef } })
      .then(function (data) {
        if (data && data.tracked) {
          safeSet(STORAGE_KEYS.affiliateTracked, currentRef);
        }
        return !!(data && data.tracked);
      })
      .catch(function () {
        return false;
      });
  }

  function checkAuthStatus() {
    var session = readJSON(STORAGE_KEYS.session);
    if (session && session.email) {
      return { authenticated: true, user: session, source: 'cache' };
    }
    return { authenticated: false, user: null, source: 'cache' };
  }

  function checkAccessLevel() {
    var auth = checkAuthStatus();
    var isPremium = !!(auth.authenticated && auth.user && auth.user.plan === 'premium');
    return { plan: isPremium ? 'premium' : 'free', isPremium: isPremium, source: 'cache' };
  }

  function register(payload) {
    return apiRequest('register.php', { method: 'POST', body: payload }).then(function (data) {
      if (data.user) {
        writeJSON(STORAGE_KEYS.session, data.user);
      }
      return data;
    });
  }

  function login(payload) {
    return apiRequest('login.php', { method: 'POST', body: payload }).then(function (data) {
      if (data.user) {
        writeJSON(STORAGE_KEYS.session, data.user);
      }
      return data.user;
    });
  }

  function logout() {
    return apiRequest('logout.php', { method: 'POST' })
      .then(function () {
        safeRemove(STORAGE_KEYS.session);
        return true;
      })
      .catch(function (error) {
        safeRemove(STORAGE_KEYS.session);
        throw error;
      });
  }

  function fetchMe() {
    return apiRequest('me.php').then(function (data) {
      if (data.authenticated && data.user) {
        writeJSON(STORAGE_KEYS.session, data.user);
      } else {
        safeRemove(STORAGE_KEYS.session);
      }
      return data;
    });
  }

  function fetchState() {
    return apiRequest('state.php');
  }

  function saveProfile(profile) {
    return apiRequest('profile.php', { method: 'POST', body: profile }).then(function (data) {
      if (data.profile) {
        writeJSON(STORAGE_KEYS.profile, data.profile);
      }
      return data.profile;
    });
  }

  function saveDiagnosis(result) {
    var answers = result && Array.isArray(result.answers) ? result.answers : [];
    return apiRequest('diagnosis.php', { method: 'POST', body: { answers: answers } }).then(function (data) {
      if (data.diagnosis) {
        writeJSON(STORAGE_KEYS.diagnosis, data.diagnosis);
      }
      return data.diagnosis;
    });
  }

  function resetDiagnosis() {
    return apiRequest('diagnosis.php', { method: 'POST', body: { reset: true } }).then(function (data) {
      safeRemove(STORAGE_KEYS.diagnosis);
      return data;
    });
  }

  function saveProgress(completedSteps) {
    var steps = Array.isArray(completedSteps) ? completedSteps : [];
    return apiRequest('progress.php', { method: 'POST', body: { completedSteps: steps } }).then(function (data) {
      if (Array.isArray(data.completedSteps)) {
        writeJSON(STORAGE_KEYS.progress, data.completedSteps);
      }
      return data.completedSteps;
    });
  }

  function activateCode(code) {
    return apiRequest('activate.php', { method: 'POST', body: { code: code } }).then(function (data) {
      if (data.user) {
        writeJSON(STORAGE_KEYS.session, data.user);
      }
      return data.user;
    });
  }

  function resendVerification() {
    return apiRequest('resend_verification.php', { method: 'POST' });
  }

  function requestPasswordReset(email) {
    return apiRequest('forgot_password.php', { method: 'POST', body: { email: email } });
  }

  function resetPassword(token, password) {
    return apiRequest('reset_password.php', { method: 'POST', body: { token: token, password: password } });
  }

  function runAi(provider, prompt) {
    return apiRequest('ai.php', { method: 'POST', body: { provider: provider, prompt: prompt } });
  }

  function fetchAiKeyStatus() {
    return apiRequest('ai_key.php');
  }

  function saveAiKey(provider, apiKey) {
    return apiRequest('ai_key.php', { method: 'POST', body: { action: 'save', provider: provider, apiKey: apiKey } });
  }

  function deleteAiKey(provider) {
    return apiRequest('ai_key.php', { method: 'POST', body: { action: 'delete', provider: provider } });
  }

  function fetchBlogContent() {
    return apiRequest('blog.php');
  }

  function submitBlogLead(email, source) {
    return apiRequest('lead.php', { method: 'POST', body: { email: email, source: source || 'blog_lead_magnet' } });
  }

  function fetchPaymentMethods() {
    return apiRequest('payment_methods.php');
  }

  function createPayment(method, phone) {
    var body = { method: method };
    if (phone) body.phone = phone;
    return apiRequest('payment_create.php', { method: 'POST', body: body });
  }

  function checkPaymentStatus(refId) {
    return apiRequest('payment_status.php?ref_id=' + encodeURIComponent(refId) + '&refresh=1');
  }

  function cacheProfile(profile) {
    writeJSON(STORAGE_KEYS.profile, profile);
  }

  function cacheDiagnosis(result) {
    writeJSON(STORAGE_KEYS.diagnosis, result);
  }

  function cacheProgress(steps) {
    writeJSON(STORAGE_KEYS.progress, steps);
  }

  function clearUserDataCache() {
    safeRemove(STORAGE_KEYS.profile);
    safeRemove(STORAGE_KEYS.diagnosis);
    safeRemove(STORAGE_KEYS.progress);
  }

  global.AuthConfig = {
    STORAGE_KEYS: STORAGE_KEYS,
    captureAffiliateRef: captureAffiliateRef,
    getAffiliateRef: getAffiliateRef,
    trackRefIfNeeded: trackRefIfNeeded,
    checkAuthStatus: checkAuthStatus,
    checkAccessLevel: checkAccessLevel,
    register: register,
    login: login,
    logout: logout,
    fetchMe: fetchMe,
    fetchState: fetchState,
    saveProfile: saveProfile,
    saveDiagnosis: saveDiagnosis,
    resetDiagnosis: resetDiagnosis,
    saveProgress: saveProgress,
    activateCode: activateCode,
    resendVerification: resendVerification,
    requestPasswordReset: requestPasswordReset,
    resetPassword: resetPassword,
    runAi: runAi,
    fetchAiKeyStatus: fetchAiKeyStatus,
    saveAiKey: saveAiKey,
    deleteAiKey: deleteAiKey,
    fetchPaymentMethods: fetchPaymentMethods,
    createPayment: createPayment,
    checkPaymentStatus: checkPaymentStatus,
    fetchBlogContent: fetchBlogContent,
    submitBlogLead: submitBlogLead,
    cacheProfile: cacheProfile,
    cacheDiagnosis: cacheDiagnosis,
    cacheProgress: cacheProgress,
    clearUserDataCache: clearUserDataCache
  };
})(window);
