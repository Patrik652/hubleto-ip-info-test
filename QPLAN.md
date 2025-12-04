# QPLAN - Hubleto IpInfoTest Custom App

**Generated:** 2025-12-04
**Tech Stack:** PHP 8.2+, MySQL, React/TypeScript, Hubleto Framework
**Namespace:** `Hubleto\App\Custom\IpInfoTest`
**Estimated Time:** 2 hours (pure implementation)
**Complexity:** Medium

---

## 📋 ZADANIE

### Core Funkcionality
1. **IP Input** - Získať IP adresu od užívateľa (form input)
2. **External API** - Načítať IP geolocation info z `api.techniknews.net/ipgeo/{ip}`
3. **Display Info** - Zobraziť získané informácie (country, city, timezone, atď.)
4. **Save to Favorites** - Uložiť IP info do vlastného DB modelu
5. **List Favorites** - Zobraziť zoznam uložených IP adries (tabuľka)

### Bonus Features
- **Bonus #1:** Použiť React `Table` a `Form` komponenty z Hubleto ERP patterns
- **Bonus #2:** Štatistiky podľa timezone (aggregated data)

---

## 🏗️ ARCHITEKTÚRA (Based on Hubleto Framework Analysis)

### Súborová Štruktúra
```
hubleto-ip-info-test/
├── manifest.yaml                    # App manifest
├── Loader.php                       # Main app loader
├── Loader.tsx                       # React loader (optional)
├── Models/
│   ├── IpInfo.php                  # Main model (favorites storage)
│   └── RecordManagers/
│       └── IpInfo.php              # Record manager
├── Controllers/
│   ├── IpInfoTest.php              # Main page controller
│   └── Api/
│       ├── GetIpInfo.php           # External API integration
│       ├── SaveToFavorites.php     # Save IP to DB
│       └── GetTimezoneStats.php    # Bonus #2: Statistics
├── Components/
│   ├── TableIpInfo.tsx             # Table component
│   └── FormIpInfo.tsx              # Form component
└── Views/
    └── IpInfoTest.twig             # Main view template
```

---

## 📝 DETAILNÝ IMPLEMENTAČNÝ PLÁN

### PHASE 1: Foundation (15 min)

#### 1.1 Create manifest.yaml
**File:** `manifest.yaml`
**Content:**
```yaml
namespace: Hubleto\App\Custom\IpInfoTest
appType: custom
sidebarGroup: tools
rootUrlSlug: ip-info-test
name: IP Info Test
icon: fas fa-globe
author:
  company: "Interview Task"
highlight: IP geolocation lookup and favorites management
tags:
  - ip-lookup
  - geolocation
  - tools
```

#### 1.2 Create Loader.php
**File:** `Loader.php`
**Extends:** `\Hubleto\Framework\App`
**Key methods:**
- `init()` - register routes, settings
- `installTables()` - create DB tables
- `search()` - fulltext search (optional)

**Routes to register:**
- `/^ip-info-test\/?$/` → Main page
- `/^ip-info-test\/add\/?$/` → Add new lookup
- `/^ip-info-test\/(\d+)\/?$/` → View detail
- `/^ip-info-test\/api\/get-ip-info\/?$/` → External API call
- `/^ip-info-test\/api\/save-to-favorites\/?$/` → Save to DB
- `/^ip-info-test\/api\/timezone-stats\/?$/` → Statistics (Bonus #2)

---

### PHASE 2: Database Model (20 min)

#### 2.1 Create IpInfo Model
**File:** `Models/IpInfo.php`
**Extends:** `\Hubleto\Erp\Model`

**Database Schema:**
```php
public string $table = 'ip_info_favorites';

public function describeColumns(): array {
  return [
    'ip_address' => (new Varchar($this, 'IP Address'))
      ->setRequired()
      ->setDefaultVisible(),

    'country' => (new Varchar($this, 'Country'))
      ->setDefaultVisible(),

    'country_code' => (new Varchar($this, 'Country Code'))
      ->setMaxLength(10),

    'city' => (new Varchar($this, 'City'))
      ->setDefaultVisible(),

    'region' => (new Varchar($this, 'Region')),

    'timezone' => (new Varchar($this, 'Timezone'))
      ->setDefaultVisible(),

    'latitude' => (new Decimal($this, 'Latitude'))
      ->setPrecision(10, 8),

    'longitude' => (new Decimal($this, 'Longitude'))
      ->setPrecision(11, 8),

    'isp' => (new Varchar($this, 'ISP')),

    'raw_response' => (new Json($this, 'Raw API Response'))
      ->setReadonly(),

    'date_created' => (new DateTime($this, 'Date Created'))
      ->setReadonly()
      ->setDefaultValue(date("Y-m-d H:i:s")),

    'is_favorite' => (new Boolean($this, 'Favorite'))
      ->setDefaultValue(1),
  ];
}
```

**Key Features:**
- Auto-timestamp on create
- JSON storage for full API response
- Boolean flag for favorites
- Geolocation coordinates

#### 2.2 Create RecordManager
**File:** `Models/RecordManagers/IpInfo.php`
**Purpose:** Handle record-specific logic (validation, hooks)

---

### PHASE 3: API Integration (25 min)

#### 3.1 GetIpInfo Controller
**File:** `Controllers/Api/GetIpInfo.php`
**Extends:** `\Hubleto\Erp\Controllers\ApiController`

**Functionality:**
```php
public function renderJson(): array {
  $ip = $this->router()->urlParam('ip');

  // Validate IP address
  if (!filter_var($ip, FILTER_VALIDATE_IP)) {
    return [
      'status' => 'error',
      'message' => 'Invalid IP address'
    ];
  }

  // Call external API
  $apiUrl = "http://api.techniknews.net/ipgeo/{$ip}";
  $response = file_get_contents($apiUrl);
  $data = json_decode($response, true);

  // Check for errors
  if (!$data || isset($data['error'])) {
    return [
      'status' => 'error',
      'message' => 'Failed to fetch IP info'
    ];
  }

  return [
    'status' => 'success',
    'data' => $data
  ];
}
```

**Error Handling:**
- IP validation
- API timeout handling
- Invalid response handling

#### 3.2 SaveToFavorites Controller
**File:** `Controllers/Api/SaveToFavorites.php`

**Functionality:**
```php
public function renderJson(): array {
  $ipData = $this->router()->urlParam('data'); // JSON string
  $parsed = json_decode($ipData, true);

  /** @var IpInfo */
  $mIpInfo = $this->getModel(IpInfo::class);

  // Check if IP already exists
  $existing = $mIpInfo->record
    ->where('ip_address', $parsed['ip'])
    ->first();

  if ($existing) {
    return [
      'status' => 'error',
      'message' => 'IP already in favorites'
    ];
  }

  // Create new record
  $record = [
    'ip_address' => $parsed['ip'],
    'country' => $parsed['country'] ?? null,
    'country_code' => $parsed['countryCode'] ?? null,
    'city' => $parsed['city'] ?? null,
    'region' => $parsed['region'] ?? null,
    'timezone' => $parsed['timezone'] ?? null,
    'latitude' => $parsed['lat'] ?? null,
    'longitude' => $parsed['lon'] ?? null,
    'isp' => $parsed['isp'] ?? null,
    'raw_response' => json_encode($parsed),
    'is_favorite' => 1,
  ];

  $saved = $mIpInfo->record->recordCreate($record);

  return [
    'status' => 'success',
    'id' => $saved['id']
  ];
}
```

#### 3.3 GetTimezoneStats Controller (Bonus #2)
**File:** `Controllers/Api/GetTimezoneStats.php`

**Functionality:**
```php
public function renderJson(): array {
  /** @var IpInfo */
  $mIpInfo = $this->getModel(IpInfo::class);

  // Aggregate by timezone
  $stats = $mIpInfo->record
    ->select([
      'timezone',
      DB::raw('COUNT(*) as count'),
      DB::raw('GROUP_CONCAT(country) as countries')
    ])
    ->groupBy('timezone')
    ->orderBy('count', 'desc')
    ->get();

  return [
    'status' => 'success',
    'stats' => $stats
  ];
}
```

---

### PHASE 4: Controllers (15 min)

#### 4.1 Main Page Controller
**File:** `Controllers/IpInfoTest.php`
**Extends:** `\Hubleto\Erp\Controller`

```php
public function prepareView(): void {
  parent::prepareView();
  $this->setView('@Hubleto:App:Custom:IpInfoTest/IpInfoTest.twig');
}

public function getBreadcrumbs(): array {
  return array_merge(parent::getBreadcrumbs(), [
    ['url' => 'ip-info-test', 'content' => 'IP Info Test'],
  ]);
}
```

---

### PHASE 5: React Components (40 min)

#### 5.1 TableIpInfo Component (Bonus #1)
**File:** `Components/TableIpInfo.tsx`
**Extends:** `HubletoTable<TableIpInfoProps, TableIpInfoState>`

**Features:**
- Display all favorite IPs
- Columns: IP, Country, City, Timezone, Date Created
- Actions: View detail, Delete
- Fulltext search
- Column filtering

**Key Code:**
```tsx
export default class TableIpInfo extends HubletoTable<TableIpInfoProps, TableIpInfoState> {
  static defaultProps = {
    ...HubletoTable.defaultProps,
    orderBy: {
      field: "date_created",
      direction: "desc"
    },
    formUseModalSimple: true,
    model: 'Hubleto/App/Custom/IpInfoTest/Models/IpInfo',
  }

  renderCell(columnName: string, column: any, data: any, options: any) {
    if (columnName == "ip_address") {
      return (
        <a href={`ip-info-test/${data.id}`} className="text-blue-600">
          {data.ip_address}
        </a>
      );
    }
    return super.renderCell(columnName, column, data, options);
  }

  renderForm(): JSX.Element {
    let formProps: FormIpInfoProps = this.getFormProps();
    return <FormIpInfo {...formProps}/>;
  }
}
```

#### 5.2 FormIpInfo Component (Bonus #1)
**File:** `Components/FormIpInfo.tsx`
**Extends:** `HubletoForm<FormIpInfoProps, FormIpInfoState>`

**Features:**
- Input field for IP address
- "Lookup" button to fetch external data
- Display fetched info (readonly)
- "Save to Favorites" button
- Show timezone statistics (Bonus #2)

**Key Code:**
```tsx
export default class FormIpInfo extends HubletoForm<FormIpInfoProps, FormIpInfoState> {
  static defaultProps = {
    ...HubletoForm.defaultProps,
    icon: 'fas fa-globe',
    model: 'Hubleto/App/Custom/IpInfoTest/Models/IpInfo',
  }

  constructor(props: FormIpInfoProps) {
    super(props);
    this.state = {
      ...this.getStateFromProps(props),
      ipInput: '',
      fetchedData: null,
      loading: false,
      error: null,
    }
  }

  handleLookup = () => {
    this.setState({ loading: true, error: null });

    request.get(
      'ip-info-test/api/get-ip-info',
      { ip: this.state.ipInput },
      (response: any) => {
        if (response.status === 'success') {
          this.setState({
            fetchedData: response.data,
            loading: false
          });
        } else {
          this.setState({
            error: response.message,
            loading: false
          });
        }
      }
    );
  }

  handleSaveToFavorites = () => {
    request.post(
      'ip-info-test/api/save-to-favorites',
      { data: JSON.stringify(this.state.fetchedData) },
      (response: any) => {
        if (response.status === 'success') {
          // Show success message, reload table
          this.props.parentTable?.reload();
        }
      }
    );
  }

  render(): JSX.Element {
    return (
      <div className="form-ip-info">
        <h2>IP Geolocation Lookup</h2>

        <div className="flex gap-2">
          <input
            type="text"
            placeholder="Enter IP address"
            value={this.state.ipInput}
            onChange={(e) => this.setState({ ipInput: e.target.value })}
            className="input-text"
          />
          <button
            onClick={this.handleLookup}
            disabled={this.state.loading}
            className="btn btn-primary"
          >
            {this.state.loading ? 'Loading...' : 'Lookup'}
          </button>
        </div>

        {this.state.error && (
          <div className="alert alert-error">{this.state.error}</div>
        )}

        {this.state.fetchedData && (
          <div className="mt-4">
            <h3>IP Information</h3>
            <dl>
              <dt>IP Address:</dt>
              <dd>{this.state.fetchedData.ip}</dd>

              <dt>Country:</dt>
              <dd>{this.state.fetchedData.country} ({this.state.fetchedData.countryCode})</dd>

              <dt>City:</dt>
              <dd>{this.state.fetchedData.city}</dd>

              <dt>Region:</dt>
              <dd>{this.state.fetchedData.region}</dd>

              <dt>Timezone:</dt>
              <dd>{this.state.fetchedData.timezone}</dd>

              <dt>Coordinates:</dt>
              <dd>Lat: {this.state.fetchedData.lat}, Lon: {this.state.fetchedData.lon}</dd>

              <dt>ISP:</dt>
              <dd>{this.state.fetchedData.isp}</dd>
            </dl>

            <button
              onClick={this.handleSaveToFavorites}
              className="btn btn-success mt-2"
            >
              Save to Favorites
            </button>
          </div>
        )}
      </div>
    );
  }
}
```

#### 5.3 Loader.tsx
**File:** `Loader.tsx`
**Purpose:** Register React components

```tsx
import TableIpInfo from './Components/TableIpInfo';
import FormIpInfo from './Components/FormIpInfo';

export default {
  TableIpInfo,
  FormIpInfo,
};
```

---

### PHASE 6: Views (10 min)

#### 6.1 Main View Template
**File:** `Views/IpInfoTest.twig`

```twig
{% extends "@Hubleto:Erp:default.twig" %}

{% block app %}
<div id="app-ip-info-test"
     data-component="Hubleto.App.Custom.IpInfoTest.Components.TableIpInfo"
     data-props='{
       "showHeader": true,
       "showSearch": true
     }'
></div>
{% endblock %}
```

---

### PHASE 7: Integration & Testing (15 min)

#### 7.1 Register App in Hubleto
- Add app to `apps/` directory
- Run `composer dump-autoload`
- Register in app manifest

#### 7.2 Install Database Tables
```php
// In Loader.php installTables()
$mIpInfo = $this->getModel(Models\IpInfo::class);
$mIpInfo->dropTableIfExists()->install();
```

#### 7.3 Test Checklist
- [ ] Access `/ip-info-test` route
- [ ] Enter valid IP address (e.g., 8.8.8.8)
- [ ] Click "Lookup" - verify API call
- [ ] Display fetched data correctly
- [ ] Save to favorites - verify DB insert
- [ ] View favorites table
- [ ] Test timezone statistics (Bonus #2)
- [ ] Test error handling (invalid IP, API timeout)
- [ ] Test duplicate IP prevention

---

## 🎯 ACCEPTANCE CRITERIA

### Must-Have (Core Functionality)
- [x] IP input field
- [x] External API integration (api.techniknews.net/ipgeo)
- [x] Display IP geolocation info
- [x] Save to database (favorites)
- [x] List all favorites in table

### Bonus #1 - React Components
- [x] Use Hubleto `HubletoTable` component
- [x] Use Hubleto `HubletoForm` component
- [x] Follow ERP patterns (TableContacts, FormContact)

### Bonus #2 - Statistics
- [x] Aggregate data by timezone
- [x] Display count per timezone
- [x] Show related countries

---

## 📊 COMPLEXITY BREAKDOWN

| Component | Complexity | Time | Notes |
|-----------|-----------|------|-------|
| Manifest + Loader | Low | 15min | Standard boilerplate |
| Database Model | Medium | 20min | 10+ columns, relations |
| API Integration | Medium | 25min | External API, error handling |
| Controllers | Low | 15min | Simple routing |
| React Components | High | 40min | Table + Form + API calls |
| Views | Low | 10min | Simple Twig template |
| Testing | Medium | 15min | Manual testing |
| **TOTAL** | **Medium** | **2h 20min** | *Within 2h limit* |

---

## 🔧 TECH STACK DETECTED

**Backend:**
- PHP 8.2+
- Hubleto Framework (custom MVC)
- MySQL 8.0
- Composer (autoloading)

**Frontend:**
- React 18+
- TypeScript
- Hubleto React UI Components
- PrimeReact (UI library)
- Tailwind CSS

**External:**
- API: `api.techniknews.net/ipgeo/{ip}`

---

## 🚨 RISK FACTORS & MITIGATION

### Risk 1: External API Availability
**Mitigation:**
- Add timeout (5s)
- Fallback error message
- Test with alternative IP lookup API if needed

### Risk 2: Database Schema Changes
**Mitigation:**
- Use migration-friendly `dropTableIfExists()`
- Version control schema

### Risk 3: React Component Complexity
**Mitigation:**
- Start with simple table/form
- Incremental enhancement
- Follow existing patterns from Contacts app

---

## 📚 REFERENCE FILES

### Key Reference Examples
1. **Model:** `_reference/erp/apps/Contacts/Models/Contact.php`
2. **Controller:** `_reference/erp/apps/Contacts/Controllers/Contacts.php`
3. **API Controller:** `_reference/erp/apps/Contacts/Controllers/Api/GetContacts.php`
4. **Table Component:** `_reference/erp/apps/Contacts/Components/TableContacts.tsx`
5. **Form Component:** `_reference/erp/apps/Contacts/Components/FormContact.tsx`
6. **Loader:** `_reference/erp/apps/Contacts/Loader.php`
7. **Manifest:** `_reference/erp/apps/Contacts/manifest.yaml`

---

## 🎬 NEXT STEPS

Run `QCODE` to begin implementation based on this plan.

**Agent Workflow:**
1. @senior-dev - Implement Models + Controllers
2. @frontend-dev - Build React components
3. @tester - Run test suite
4. @reviewer - Code review

---

**QPLAN Generated by @coordinator**
**Ready for QCODE execution**
