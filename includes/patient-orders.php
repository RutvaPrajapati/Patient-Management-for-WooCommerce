<?php
// Patient Orders UI
function render_patient_orders_page() {
  $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0; ?>
  <div class="wrap mx-4">
    <h1>Patient Orders</h1>
    <input type="hidden" id="patient_user_id" value="<?php echo esc_attr($user_id); ?>">
    <div class="patient-tabs" style="margin-bottom:15px;">
      <button class="tab-btn active" data-status="all">All (<span id="count-all">0</span>)</button>
      <button class="tab-btn" data-status="processing">Processing (<span id="count-dispensed">0</span>)</button>
      <button class="tab-btn" data-status="pending">Pending (<span id="count-pending">0</span>)</button>
      <button class="tab-btn" data-status="completed">Completed (<span id="count-completed">0</span>)</button>
      <button class="tab-btn" data-status="cancelled">Declined (<span id="count-cancelled">0</span>)</button>

      <button id="clearFilters" style="color:red;">Clear</button>
    </div>
    <div style="display:flex; gap:10px; margin-bottom:15px;">
      <select id="limitOrders">
        <option value="10">Show 10</option>
        <option value="25">Show 25</option>
        <option value="50">Show 50</option>
        <option value="100">Show 100</option>
      </select>
      <input type="date" id="filterDate">
      <input type="text" id="searchOrders" placeholder="Search by order #, email or name" style="width: 265px;">
      <button id="searchBtn">Search</button>
    </div>
    <table class="widefat striped">
      <thead>
        <tr>
          <th>Order details</th>
          <th>Treatment</th>
          <th>Medications</th>
          <th>Payment details</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody id="ordersTableBody">
        <tr>
          <td colspan="4">Loading...</td>
        </tr>
      </tbody>
    </table>
  </div>
  <style>
    .tab-btn {
      border: 1px solid #236f76;
      background: #fff;
      color: #236f76;
      padding: 6px 12px;
      margin-right: 5px;
      cursor: pointer;
    }

    .tab-btn.active {
      background: #236f76;
      color: #fff;
    }

    .action-btn {
      display: block;
      margin-bottom: 5px;
      padding: 6px 10px;
      color: #fff;
      border-radius: 3px;
      text-decoration: none;
      font-size: 13px;
      text-align: center;
    }

    .process-btn {
      background: #236f76;
      border: 1px solid #236f76;
    }

    .process-btn:hover {
      color: #236f76;
      background: #ffffff;
    }
  </style>
  <script>
    jQuery(function($) {
      let currentStatus = 'all';

      function loadOrders() {
        $.post(ajaxurl, {
          action: 'load_patient_orders',
          status: currentStatus,
          limit: $('#limitOrders').val(),
          date: $('#filterDate').val(),
          search: $('#searchOrders').val(),
          user_id: $('#patient_user_id').val()
        }, function(res) {
          if (res.success) {
            $('#ordersTableBody').html(res.data.html);
            updateCounts(res.data.counts);
          }
        });
      }

      function updateCounts(counts) {
        $('#count-all').text(counts.all);
        $('#count-pending').text(counts.pending);
        $('#count-completed').text(counts.completed);
        $('#count-cancelled').text(counts.cancelled);
        $('#count-dispensed').text(counts.processing);
      }
      $('.tab-btn').on('click', function() {
        $('.tab-btn').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        loadOrders();
      });
      $('#clearFilters').on('click', function() {
        $('#filterDate').val('');
        $('#searchOrders').val('');
        currentStatus = 'all';
        $('.tab-btn').removeClass('active');
        $('.tab-btn[data-status="all"]').addClass('active');
        loadOrders();
      });
      $('#searchBtn, #limitOrders').on('click change', function() {
        loadOrders();
      });
      loadOrders();
    });
  </script>
<?php
}