import React, { Component } from 'react';
import FormIpInfo from './FormIpInfo';
import TableIpInfo from './TableIpInfo';

interface AppState {
  refreshTrigger: number;
}

export default class App extends Component<{}, AppState> {
  constructor(props: {}) {
    super(props);
    this.state = {
      refreshTrigger: 0,
    };
  }

  handleSaveSuccess = () => {
    // Trigger table reload by changing refreshTrigger
    this.setState({ refreshTrigger: Date.now() });
  }

  render() {
    return (
      <div className="container-fluid mt-4">
        <div className="row">
          <div className="col-12">
            <h1 className="mb-4">
              <i className="fas fa-globe"></i> IP Info Test
              <small className="text-muted ml-2">IP Geolocation Lookup & Favorites</small>
            </h1>
          </div>
        </div>

        <div className="row">
          <div className="col-md-5 mb-4">
            <FormIpInfo onSaveSuccess={this.handleSaveSuccess} />
          </div>

          <div className="col-md-7 mb-4">
            <TableIpInfo refreshTrigger={this.state.refreshTrigger} />
          </div>
        </div>
      </div>
    );
  }
}
