(function (global) {
  'use strict';

  var configuredAdminBase = (global.BISNISASISTEN_CONFIG && global.BISNISASISTEN_CONFIG.adminApiBaseUrl) || 'api/admin/';
  var API_BASE = configuredAdminBase.slice(-1) === '/' ? configuredAdminBase : (configuredAdminBase + '/');
  var csrfToken = '';

  function setCsrfToken(token) {
    csrfToken = token || '';
  }

  function buildQuery(params) {
    var search = new URLSearchParams();
    if (params) {
      Object.keys(params).forEach(function (key) {
        var value = params[key];
        if (value !== undefined && value !== null && value !== '') {
          search.set(key, value);
        }
      });
    }
    var query = search.toString();
    return query ? ('?' + query) : '';
  }

  function apiRequest(endpoint, options) {
    options = options || {};
    var fetchOptions = {
      method: options.method || 'GET',
      headers: { Accept: 'application/json' },
      credentials: 'include'
    };
    if (csrfToken) {
      fetchOptions.headers['X-CSRF-Token'] = csrfToken;
    }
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
            message = 'Permintaan gagal (405). Pastikan server API PHP aktif (XAMPP lokal atau subdomain API produksi).';
          } else if (!validJson) {
            if (trimmed.toLowerCase().indexOf('<?php') !== -1) {
              message = 'Respons bukan API (HTTP ' + response.status + '): server mengirim kode PHP, bukan JSON. Pastikan API PHP/MySQL aktif di subdomain API atau XAMPP lokal, lalu hard refresh.';
            } else if (trimmed.charAt(0) === '<') {
              message = 'Respons bukan API (HTTP ' + response.status + '): server mengirim halaman HTML, bukan JSON. Pastikan API mengarah ke server PHP/MySQL (subdomain API atau XAMPP lokal), lalu hard refresh.';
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

  function getMe() {
    return apiRequest('me.php').then(function (data) {
      if (data.csrfToken) setCsrfToken(data.csrfToken);
      return data;
    });
  }

  function login(payload) {
    return apiRequest('login.php', { method: 'POST', body: payload }).then(function (data) {
      if (data.csrfToken) setCsrfToken(data.csrfToken);
      return data;
    });
  }

  function logout() {
    return apiRequest('logout.php', { method: 'POST' }).then(function (data) {
      if (data && data.csrfToken) {
        setCsrfToken(data.csrfToken);
      } else {
        csrfToken = '';
      }
      return data;
    });
  }

  function dashboard() {
    return apiRequest('dashboard.php');
  }

  function users(params) {
    return apiRequest('users.php' + buildQuery(params));
  }

  function userDetail(id) {
    return apiRequest('users.php' + buildQuery({ id: id }));
  }

  function userAction(payload) {
    return apiRequest('users.php', { method: 'POST', body: payload });
  }

  function blogList(params) {
    return apiRequest('blog.php' + buildQuery(params));
  }

  function blogDetail(id) {
    return apiRequest('blog.php' + buildQuery({ id: id }));
  }

  function blogSave(payload) {
    return apiRequest('blog.php', { method: 'POST', body: payload });
  }

  function blogDelete(id) {
    return apiRequest('blog.php', { method: 'POST', body: { action: 'delete', id: id } });
  }

  function leads(params) {
    return apiRequest('leads.php' + buildQuery(params));
  }

  function leadDelete(payload) {
    return apiRequest('leads.php', { method: 'POST', body: payload });
  }

  function ads() {
    return apiRequest('ads.php');
  }

  function adSave(payload) {
    return apiRequest('ads.php', { method: 'POST', body: payload });
  }

  function premium() {
    return apiRequest('premium.php');
  }

  function premiumAction(payload) {
    return apiRequest('premium.php', { method: 'POST', body: payload });
  }

  function affiliate(params) {
    return apiRequest('affiliate.php' + buildQuery(params));
  }

  function affiliateDetail(id) {
    return apiRequest('affiliate.php' + buildQuery({ affiliateId: id }));
  }

  function affiliateAction(payload) {
    return apiRequest('affiliate.php', { method: 'POST', body: payload });
  }

  function ai(params) {
    return apiRequest('ai.php' + buildQuery(params));
  }

  function aiDetail(id) {
    return apiRequest('ai.php' + buildQuery({ id: id }));
  }

  function settings() {
    return apiRequest('settings.php');
  }

  function settingsAction(payload) {
    return apiRequest('settings.php', { method: 'POST', body: payload });
  }

  function audit(params) {
    return apiRequest('audit.php' + buildQuery(params));
  }

  function payments(params) {
    return apiRequest('payments.php' + buildQuery(params));
  }

  function paymentDetail(id) {
    return apiRequest('payments.php' + buildQuery({ id: id }));
  }

  function paymentRefresh(id) {
    return apiRequest('payments.php', { method: 'POST', body: { action: 'refresh_status', id: id } });
  }

  function exportUrl(type) {
    return API_BASE + 'export.php?type=' + encodeURIComponent(type);
  }

  global.AdminConfig = {
    setCsrfToken: setCsrfToken,
    me: getMe,
    csrf: function () {
      return apiRequest('csrf.php').then(function (data) {
        if (data.csrfToken) setCsrfToken(data.csrfToken);
        return data;
      });
    },
    login: login,
    logout: logout,
    dashboard: dashboard,
    users: users,
    userDetail: userDetail,
    userAction: userAction,
    blogList: blogList,
    blogDetail: blogDetail,
    blogSave: blogSave,
    blogDelete: blogDelete,
    leads: leads,
    leadDelete: leadDelete,
    ads: ads,
    adSave: adSave,
    premium: premium,
    premiumAction: premiumAction,
    affiliate: affiliate,
    affiliateDetail: affiliateDetail,
    affiliateAction: affiliateAction,
    ai: ai,
    aiDetail: aiDetail,
    settings: settings,
    settingsAction: settingsAction,
    audit: audit,
    payments: payments,
    paymentDetail: paymentDetail,
    paymentRefresh: paymentRefresh,
    exportUrl: exportUrl
  };
})(window);
