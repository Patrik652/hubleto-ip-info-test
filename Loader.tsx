import HubletoApp from '@hubleto/react-ui/ext/HubletoApp'
import App from "./Components/App"
import FormIpInfo from "./Components/FormIpInfo"
import TableIpInfo from "./Components/TableIpInfo"

class IpInfoTestApp extends HubletoApp {
  init() {
    super.init();

    // register react components
    globalThis.main.registerReactComponent('IpInfoTestApp', App);
    globalThis.main.registerReactComponent('IpInfoTestFormIpInfo', FormIpInfo);
    globalThis.main.registerReactComponent('IpInfoTestTableIpInfo', TableIpInfo);
  }
}

// register app
globalThis.main.registerApp('Hubleto/App/Custom/IpInfoTest', new IpInfoTestApp());
