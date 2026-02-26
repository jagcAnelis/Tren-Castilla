{extends file='page.tpl'}

{block name='page_title'}
  {l s='Material reservation' mod='materialreservation'}
{/block}

{block name='page_content'}
  {if isset($notifications.messages) && $notifications.messages|@count}
    <div class="notifications">
      {if $notifications.nw_error}
        <div class="alert alert-danger" role="alert">
          <ul class="mb-0">
            {foreach from=$notifications.messages item=m}
              <li>{$m}</li>
            {/foreach}
          </ul>
        </div>
      {else}
        <div class="alert alert-success" role="alert">
          <ul class="mb-0">
            {foreach from=$notifications.messages item=m}
              <li>{$m}</li>
            {/foreach}
          </ul>
        </div>
      {/if}
    </div>
  {/if}

  <form action="{$link->getModuleLink('materialreservation','reserve')|escape:'htmlall':'UTF-8'}" method="post" class="contact-form">
    <section class="form-fields">
      <div class="form-group row">
        <label class="col-md-3 form-control-label" for="mr_name">
          {l s='Name' mod='materialreservation'}
        </label>
        <div class="col-md-6">
          <input id="mr_name" class="form-control" type="text" name="mr_name" value="{$mr.name|escape:'htmlall':'UTF-8'}" required maxlength="128" />
        </div>
      </div>

      <div class="form-group row">
        <label class="col-md-3 form-control-label" for="mr_email">
          {l s='Email' mod='materialreservation'}
        </label>
        <div class="col-md-6">
          <input id="mr_email" class="form-control" type="email" name="mr_email" value="{$mr.email|escape:'htmlall':'UTF-8'}" required maxlength="128" />
        </div>
      </div>

      <div class="form-group row">
        <label class="col-md-3 form-control-label" for="mr_phone">
          {l s='Phone' mod='materialreservation'}
        </label>
        <div class="col-md-6">
          <input id="mr_phone" class="form-control" type="tel" name="mr_phone" value="{$mr.phone|escape:'htmlall':'UTF-8'}" required maxlength="64" />
        </div>
      </div>

      <div class="form-group row">
        <label class="col-md-3 form-control-label">
          {l s='Products to reserve' mod='materialreservation'}
        </label>
        <div class="col-md-6">
          <div class="mr-product-search-wrapper">
            <div class="input-group">
              <input type="text" id="mr_product_search" class="form-control" 
                     placeholder="{l s='Search by name or reference...' mod='materialreservation'}" 
                     autocomplete="off" />
              <div class="input-group-append">
                <span class="input-group-text">
                  <i class="material-icons">search</i>
                </span>
              </div>
            </div>
            <div id="mr_search_results" class="mr-search-results" style="display:none;"></div>
          </div>
          
          <div id="mr_selected_products" class="mr-selected-products" style="margin-top:15px;">
            <p class="text-muted" id="mr_no_products_msg">
              {l s='No products selected. Use the search above to add products.' mod='materialreservation'}
            </p>
          </div>
          
          <input type="hidden" name="mr_products[]" id="mr_products_input" value="" />
        </div>
      </div>

      {* Honeypot - must stay empty *}
      <div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">
        <label for="{$mr_honeypot|escape:'htmlall':'UTF-8'}">Do not fill</label>
        <input id="{$mr_honeypot|escape:'htmlall':'UTF-8'}" type="text" name="{$mr_honeypot|escape:'htmlall':'UTF-8'}" value="" autocomplete="off" />
      </div>

      <input type="hidden" name="token" value="{$mr.token|escape:'htmlall':'UTF-8'}" />
    </section>

    <footer class="form-footer text-sm-right">
      <input type="hidden" name="submitMaterialReservation" value="1" />
      <button class="btn btn-primary" type="submit">
        {l s='Send request' mod='materialreservation'}
      </button>
    </footer>
  </form>
  
  <script>
    // Translations
    var mrTranslations = {
      removeProduct: '{l s='Remove product' mod='materialreservation'|escape:'javascript':'UTF-8'}',
      reference: '{l s='Reference:' mod='materialreservation'|escape:'javascript':'UTF-8'}',
      noProductsFound: '{l s='No products found' mod='materialreservation'|escape:'javascript':'UTF-8'}',
      errorSearching: '{l s='Error searching products' mod='materialreservation'|escape:'javascript':'UTF-8'}',
      selectAtLeastOne: '{l s='Please select at least one product.' mod='materialreservation'|escape:'javascript':'UTF-8'}'
    };
    
    // Wait for jQuery and DOM
    function initMaterialReservation() {
      if (typeof jQuery === 'undefined') {
        setTimeout(initMaterialReservation, 100);
        return;
      }
      
      var $ = jQuery;
      var searchUrl = '{$search_url|escape:'javascript':'UTF-8'}';
      var searchTimeout = null;
      var selectedProducts = [];
      
      var $searchInput = $('#mr_product_search');
      if ($searchInput.length === 0) {
        return;
      }
      
      var $searchResults = $('#mr_search_results');
      var $selectedContainer = $('#mr_selected_products');
      var $noProductsMsg = $('#mr_no_products_msg');
      
      function updateProductsInput() {
        var ids = selectedProducts.map(function(p) { return p.id; });
        $('input[name^="mr_products[]"]').not('#mr_products_input').remove();
        ids.forEach(function(id) {
          $('<input>').attr({
            type: 'hidden',
            name: 'mr_products[]',
            value: id
          }).appendTo($selectedContainer);
        });
      }
      
      function renderSelectedProducts() {
        $selectedContainer.find('.mr-product-item').remove();
        
        if (selectedProducts.length === 0) {
          $noProductsMsg.show();
          updateProductsInput();
          return;
        }
        
        $noProductsMsg.hide();
        
        selectedProducts.forEach(function(product, index) {
          var $item = $('<div class="mr-product-item" style="margin-bottom:10px;padding:10px;background:#f8f9fa;border:1px solid #dee2e6;border-radius:4px;display:flex;justify-content:space-between;align-items:center;">' +
            '<div>' +
              '<strong>' + escapeHtml(product.name) + '</strong><br />' +
              '<small class="text-muted">' + escapeHtml(mrTranslations.reference) + ' ' + escapeHtml(product.reference) + '</small>' +
            '</div>' +
            '<button type="button" class="btn btn-sm btn-danger mr-remove-product" data-index="' + index + '" title="' + escapeHtml(mrTranslations.removeProduct) + '" aria-label="' + escapeHtml(mrTranslations.removeProduct) + '" style="margin-left:10px;">' +
              '<i class="fa fa-trash-o" aria-hidden="true"></i>' +
            '</button>' +
          '</div>');
          
          $selectedContainer.append($item);
        });
        
        updateProductsInput();
      }
      
      function escapeHtml(text) {
        if (text == null) return '';
        var map = {
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
      }
      
      function searchProducts(query) {
        if (query.length < 2) {
          $searchResults.hide().empty();
          return;
        }
        
        $.ajax({
          url: searchUrl,
          method: 'POST',
          data: { 
            q: query,
            action: 'searchProducts',
            ajax: 1
          },
          dataType: 'json',
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          },
          success: function(response) {
            if (response.products && response.products.length > 0) {
              var html = '<div class="list-group" style="position:absolute;z-index:1000;width:100%;max-height:300px;overflow-y:auto;background:white;border:1px solid #ddd;border-radius:4px;margin-top:5px;">';
              
              response.products.forEach(function(product) {
                var isSelected = selectedProducts.some(function(p) { return p.id === product.id; });
                if (!isSelected) {
                  html += '<a href="#" class="list-group-item list-group-item-action mr-product-result" data-id="' + product.id + '" data-name="' + escapeHtml(product.name) + '" data-reference="' + escapeHtml(product.reference) + '" style="cursor:pointer;">' +
                    '<strong>' + escapeHtml(product.name) + '</strong><br />' +
                    '<small class="text-muted">' + escapeHtml(mrTranslations.reference) + ' ' + escapeHtml(product.reference) + '</small>' +
                  '</a>';
                }
              });
              
              html += '</div>';
              $searchResults.html(html).show();
            } else {
              $searchResults.html('<div class="list-group-item">' + escapeHtml(mrTranslations.noProductsFound) + '</div>').show();
            }
          },
          error: function() {
            $searchResults.html('<div class="list-group-item text-danger">' + escapeHtml(mrTranslations.errorSearching) + '</div>').show();
          }
        });
      }
      
      $searchInput.on('input', function() {
        var query = $(this).val();
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
          searchProducts(query);
        }, 300);
      });
      
      $(document).on('click', '.mr-product-result', function(e) {
        e.preventDefault();
        var $this = $(this);
        selectedProducts.push({
          id: parseInt($this.data('id')) || 0,
          name: String($this.data('name') || ''),
          reference: String($this.data('reference') || '-')
        });
        $searchInput.val('');
        $searchResults.hide().empty();
        renderSelectedProducts();
      });
      
      $(document).on('click', '.mr-remove-product', function(e) {
        e.preventDefault();
        var index = parseInt($(this).data('index'));
        selectedProducts.splice(index, 1);
        renderSelectedProducts();
      });
      
      $(document).on('click', function(e) {
        if (!$(e.target).closest('.mr-product-search-wrapper').length) {
          $searchResults.hide();
        }
      });
      
      // Validate form submission
      $('form.contact-form').on('submit', function(e) {
        if (selectedProducts.length === 0) {
          e.preventDefault();
          alert(mrTranslations.selectAtLeastOne);
          return false;
        }
      });
    }
    
    // Initialize when DOM and jQuery are ready
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', function() {
        setTimeout(initMaterialReservation, 100);
      });
    } else {
      setTimeout(initMaterialReservation, 100);
    }
  </script>
{/block}
