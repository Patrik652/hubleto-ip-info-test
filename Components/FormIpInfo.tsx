import React, { Component } from 'react';

interface FormIpInfoProps {
  onSaveSuccess?: () => void;
}

interface FormIpInfoState {
  ipInput: string;
  loading: boolean;
  error: string | null;
  fetchedData: any | null;
  saveSuccess: boolean;
}

export default class FormIpInfo extends Component<FormIpInfoProps, FormIpInfoState> {
  constructor(props: FormIpInfoProps) {
    super(props);
    this.state = {
      ipInput: '',
      loading: false,
      error: null,
      fetchedData: null,
      saveSuccess: false,
    };
  }

  handleInputChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    this.setState({ ipInput: e.target.value, error: null, saveSuccess: false });
  }

  handleLookup = async () => {
    const { ipInput } = this.state;

    if (!ipInput.trim()) {
      this.setState({ error: 'Please enter an IP address' });
      return;
    }

    this.setState({ loading: true, error: null, fetchedData: null });

    try {
      const response = await fetch(`/ip-info-test/api/get-ip-info?ip=${encodeURIComponent(ipInput)}`);
      const data = await response.json();

      if (data.status === 'success') {
        this.setState({
          fetchedData: data.data,
          loading: false
        });
      } else {
        this.setState({
          error: data.message || 'Failed to fetch IP info',
          loading: false
        });
      }
    } catch (err) {
      this.setState({
        error: 'Network error: ' + (err instanceof Error ? err.message : 'Unknown error'),
        loading: false
      });
    }
  }

  handleSaveToFavorites = async () => {
    const { fetchedData } = this.state;

    if (!fetchedData) {
      this.setState({ error: 'No data to save' });
      return;
    }

    this.setState({ loading: true, error: null });

    try {
      const response = await fetch('/ip-info-test/api/save-to-favorites', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `data=${encodeURIComponent(JSON.stringify(fetchedData))}`
      });

      const data = await response.json();

      if (data.status === 'success') {
        this.setState({
          saveSuccess: true,
          loading: false,
          ipInput: '',
          fetchedData: null
        });

        // Notify parent to reload table
        if (this.props.onSaveSuccess) {
          this.props.onSaveSuccess();
        }
      } else {
        this.setState({
          error: data.message || 'Failed to save to favorites',
          loading: false
        });
      }
    } catch (err) {
      this.setState({
        error: 'Network error: ' + (err instanceof Error ? err.message : 'Unknown error'),
        loading: false
      });
    }
  }

  render() {
    const { ipInput, loading, error, fetchedData, saveSuccess } = this.state;

    return (
      <div className="card">
        <div className="card-header">
          <h3><i className="fas fa-globe"></i> IP Geolocation Lookup</h3>
        </div>
        <div className="card-body">
          {/* Input Section */}
          <div className="form-group">
            <label htmlFor="ip-input">IP Address:</label>
            <div className="flex gap-2">
              <input
                id="ip-input"
                type="text"
                className="form-control"
                placeholder="Enter IP address (e.g., 8.8.8.8)"
                value={ipInput}
                onChange={this.handleInputChange}
                onKeyPress={(e) => e.key === 'Enter' && this.handleLookup()}
                disabled={loading}
              />
              <button
                className="btn btn-primary"
                onClick={this.handleLookup}
                disabled={loading || !ipInput.trim()}
              >
                {loading ? (
                  <><i className="fas fa-spinner fa-spin"></i> Loading...</>
                ) : (
                  <><i className="fas fa-search"></i> Lookup</>
                )}
              </button>
            </div>
          </div>

          {/* Error Message */}
          {error && (
            <div className="alert alert-danger mt-3">
              <i className="fas fa-exclamation-triangle"></i> {error}
            </div>
          )}

          {/* Success Message */}
          {saveSuccess && (
            <div className="alert alert-success mt-3">
              <i className="fas fa-check-circle"></i> IP info saved to favorites successfully!
            </div>
          )}

          {/* Fetched Data Display */}
          {fetchedData && (
            <div className="mt-4">
              <h4 className="mb-3"><i className="fas fa-info-circle"></i> IP Information</h4>
              <table className="table table-striped">
                <tbody>
                  <tr>
                    <th style={{width: '30%'}}>IP Address:</th>
                    <td><strong>{fetchedData.ip}</strong></td>
                  </tr>
                  <tr>
                    <th>Country:</th>
                    <td>
                      {fetchedData.country || 'N/A'}
                      {fetchedData.countryCode && ` (${fetchedData.countryCode})`}
                    </td>
                  </tr>
                  <tr>
                    <th>City:</th>
                    <td>{fetchedData.city || 'N/A'}</td>
                  </tr>
                  <tr>
                    <th>Region:</th>
                    <td>{fetchedData.region || 'N/A'}</td>
                  </tr>
                  <tr>
                    <th>Timezone:</th>
                    <td>{fetchedData.timezone || 'N/A'}</td>
                  </tr>
                  <tr>
                    <th>Coordinates:</th>
                    <td>
                      {fetchedData.lat && fetchedData.lon
                        ? `Lat: ${fetchedData.lat}, Lon: ${fetchedData.lon}`
                        : 'N/A'}
                    </td>
                  </tr>
                  <tr>
                    <th>ISP:</th>
                    <td>{fetchedData.isp || 'N/A'}</td>
                  </tr>
                  {fetchedData.org && (
                    <tr>
                      <th>Organization:</th>
                      <td>{fetchedData.org}</td>
                    </tr>
                  )}
                  {fetchedData.as && (
                    <tr>
                      <th>AS Number:</th>
                      <td>{fetchedData.as}</td>
                    </tr>
                  )}
                </tbody>
              </table>

              <div className="mt-3">
                <button
                  className="btn btn-success"
                  onClick={this.handleSaveToFavorites}
                  disabled={loading}
                >
                  <i className="fas fa-star"></i> Save to Favorites
                </button>
              </div>
            </div>
          )}
        </div>
      </div>
    );
  }
}
