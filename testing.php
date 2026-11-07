<section class="dashboard-container js-tabs-root-dashboard">

  <aside id="sidebar">
    <div class="dashboard-logo-container">
      <a href="index.html"><img src="images/logowhite.png" alt=""></a>
    </div>

    <button class="dashboard-tab-button dashboards-tab-active" data-tab="1" type="button">Overview/Analytics</button>
    <button class="dashboard-tab-button" data-tab="2" type="button">User Management</button>
    <button class="dashboard-tab-button" data-tab="3" type="button">Classes & Courses</button>
    <button class="dashboard-tab-button" data-tab="4" type="button">Documents & Admissions</button>
    <button class="dashboard-tab-button" data-tab="5" type="button">Announcements / Notifications</button>
    <button class="dashboard-tab-button" data-tab="6" type="button">System Settings</button>
  </aside>

  <main id="main-content">

    <div class="dashboards-header-outer-container">
      <div class="dashboards-header">

        <div class="dashboards-header-left">
          <h1>Welcome to STI</h1>
        </div>

        <div class="dashboard-middle-header">
          <form action="" class="search-form">
            <input type="search" placeholder="Search students, teachers, classes...">
            <button type="submit"><i class="fa-brands fa-searchengin"></i></button>
          </form>
        </div>

        <div class="dashboards-header-right">
          <span>Academic Year: 2025-2026</span>

          <div class="dashboard-icons-container">
            <i class="fa-solid fa-user"></i>
            <i class="fa-solid fa-bell"></i>
            <i class="fa-solid fa-gear"></i>
            <i class="fa-solid fa-question"></i>
          </div>
        </div>

      </div>
    </div>


    <!-- TAB 1 -->
    <div class="dashboard-tabs-content dashboards-content-active" data-tab="1">

      <div class="dashboard-card-outer-container">
        <div class="dashboard-card-container">

          <?php foreach ($cards as $card_item): ?>

          <div class="card-child">

            <div class="card-child-left">
              <img src="<?= h($card_item['img']) ?>" alt="">
            </div>

            <div class="card-child-right">
              <span><?= (int)($dashboard_counts[$card_item['key']] ?? 0) ?></span>
              <h2><?= h($card_item['title']) ?></h2>
            </div>

          </div>

          <?php endforeach; ?>

        </div>
      </div>


      <div class="socratetech-statistic">

        <div class="socratetech-statistic-left">
          <h1>Attendance Rate</h1>
          <div id="chart"></div>
        </div>

        <div class="socratetech-statistic-right">
          <h1>Performance Statistics</h1>
          <div id="performanceChart"></div>
        </div>

      </div>

    </div>



    <!-- TAB 2 -->
    <div class="dashboard-tabs-content" data-tab="2">

      <div class="user-management-tab-container js-tabs-root-user-mgmt">

        <div class="user-management-button-container">
          <button class="user-management-tab-button userManagementActiveButton" data-tab="1" type="button">Admins</button>
          <button class="user-management-tab-button" data-tab="2" type="button">Teachers</button>
          <button class="user-management-tab-button" data-tab="3" type="button">Students</button>
          <button class="user-management-tab-button" data-tab="4" type="button">Parents</button>
        </div>


        <?php
          $admin_rows   = (array)($dashboard_lists['admins'] ?? []);
          $teacher_rows = (array)($dashboard_lists['teachers'] ?? []);
          $student_rows = (array)($dashboard_lists['students'] ?? []);
          $parent_rows  = (array)($dashboard_lists['parents'] ?? []);
        ?>


        <div class="user-management-content-container userManagementActiveContentContainer" data-tab="1">

        </div>

        <div class="user-management-content-container" data-tab="2">
          ...
        </div>

        <div class="user-management-content-container" data-tab="3">
          ...
        </div>

        <div class="user-management-content-container" data-tab="4">
          ...
        </div>

      </div>
    </div>



    <!-- TAB 3 -->
    <div class="dashboard-tabs-content" data-tab="3">

      <div class="classes-main-container js-tabs-root-classes">

        <div class="classes-buttons-tab-container">
          <button class="class-button-tab button classesTabActive" data-tab="1" type="button">7e</button>
          <button class="class-button-tab button" data-tab="2" type="button">8e</button>
          <button class="class-button-tab button" data-tab="3" type="button">9e</button>
          <button class="class-button-tab button" data-tab="4" type="button">NS1</button>
          <button class="class-button-tab button" data-tab="5" type="button">NS2</button>
          <button class="class-button-tab button" data-tab="6" type="button">NS3</button>
          <button class="class-button-tab button" data-tab="7" type="button">NS4</button>
        </div>



        <div class="classes-content-container classesContentContainerActive" data-tab="1">

          <div class="classes-buttons-info-container js-tabs-root-class-info">
            <button class="class-button-tab-info button classInfoActiveButton" data-tab="1" type="button">Basic Info</button>
            <button class="class-button-tab-info button" data-tab="2" type="button">Courses</button>
            <button class="class-button-tab-info button" data-tab="3" type="button">Schedule</button>
            <button class="class-button-tab-info button" data-tab="4" type="button">Students</button>
          </div>


          <!-- Basic Info -->
          <div class="classes-content-info-container classInfoActiveContent" data-tab="1">

            <div class="basic-info-container">

              <div class="basic-info">
                <span><?= h((string)($selected_data['class_name'] ?? '')) ?></span>
                <h2>Academic Year: 2025-2026</h2>
              </div>

            </div>

          </div>


          <!-- Courses -->
          <div class="classes-content-info-container" data-tab="2">
            ...
          </div>


          <!-- Schedule -->
          <div class="classes-content-info-container schedule-container" data-tab="3">
            ...
          </div>


          <!-- Students -->
          <div class="classes-content-info-container" data-tab="4">
            ...
          </div>

        </div>

      </div>

    </div>


    <div class="dashboard-tabs-content" data-tab="4">
      Documents & Admissions…
    </div>

    <div class="dashboard-tabs-content" data-tab="5">
      Announcements / Notifications…
    </div>

    <div class="dashboard-tabs-content" data-tab="6">
      System Settings…
    </div>

  </main>

</section>