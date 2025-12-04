import React, { Component } from 'react';

interface TableIpInfoProps {
  refreshTrigger?: number;
}

interface TableIpInfoState {
  favorites: any[];
  stats: any[];
  loading: boolean;
  error: string | null;
  showStats: boolean;
  statsLoading: boolean;
}

export default class TableIpInfo extends Component<TableIpInfoProps, TableIpInfoState> {
  constructor(props: TableIpInfoProps) {
    super(props);
    this.state = {
      favorites: [],
      stats: [],
      loading: true,
      error: null,
      showStats: false,
      statsLoading: false,
    };
  }

  componentDidMount() {
    this.loadFavorites();
  }

  componentDidUpdate(prevProps: TableIpInfoProps) {
    // Reload when parent triggers refresh
    if (prevProps.refreshTrigger !== this.props.refreshTrigger) {
      this.loadFavorites();
    }
  }

  loadFavorites = async () => {
    this.setState({ loading: true, error: null });

    try {
      const response = await fetch('/ip-info-test/api/list-favorites');
      const data = await response.json();

      if (data.status === 'success') {
        this.setState({
          favorites: data.data || [],
          loading: false
        });
      } else {
        this.setState({
          error: data.message || 'Failed to load favorites',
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

  loadTimezoneStats = async () => {
    this.setState({ statsLoading: true });

    try {
      const response = await fetch('/ip-info-test/api/timezone-stats');
      const data = await response.json();

      if (data.status === 'success') {
        this.setState({
          stats: data.stats || [],
          statsLoading: false,
          showStats: true
        });
      } else {
        this.setState({
          error: data.message || 'Failed to load statistics',
          statsLoading: false
        });
      }
    } catch (err) {
      this.setState({
        error: 'Network error: ' + (err instanceof Error ? err.message : 'Unknown error'),
        statsLoading: false
      });
    }
  }

  toggleStats = () => {
    const { showStats } = this.state;

    if (!showStats) {
      this.loadTimezoneStats();
    } else {
      this.setState({ showStats: false });
    }
  }

  formatDate = (dateString: string) => {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleString();
  }

  render() {
    const { favorites, stats, loading, error, showStats, statsLoading } = this.state;

    if (loading) {
      return (
        <div className="card">
          <div className="card-body text-center">
            <i className="fas fa-spinner fa-spin fa-2x"></i>
            <p className="mt-2">Loading favorites...</p>
          </div>
        </div>
      );
    }

    return (
      <div className="card">
        <div className="card-header flex justify-between items-center">
          <h3><i className="fas fa-star"></i> IP Favorites ({favorites.length})</h3>
          <button
            className="btn btn-sm btn-info"
            onClick={this.toggleStats}
            disabled={statsLoading}
          >
            {statsLoading ? (
              <><i className="fas fa-spinner fa-spin"></i> Loading...</>
            ) : showStats ? (
              <><i className="fas fa-chart-bar"></i> Hide Statistics</>
            ) : (
              <><i className="fas fa-chart-bar"></i> Show Timezone Stats</>
            )}
          </button>
        </div>
        <div className="card-body">
          {/* Error Message */}
          {error && (
            <div className="alert alert-danger">
              <i className="fas fa-exclamation-triangle"></i> {error}
            </div>
          )}

          {/* Timezone Statistics (Bonus #2) */}
          {showStats && (
            <div className="mb-4 p-3 bg-light rounded">
              <h4><i className="fas fa-clock"></i> Timezone Statistics</h4>
              {stats.length > 0 ? (
                <table className="table table-sm table-striped mt-2">
                  <thead>
                    <tr>
                      <th>Timezone</th>
                      <th>Count</th>
                      <th>%</th>
                      <th>Countries</th>
                    </tr>
                  </thead>
                  <tbody>
                    {stats.map((stat, index) => (
                      <tr key={index}>
                        <td><strong>{stat.timezone}</strong></td>
                        <td>{stat.count}</td>
                        <td>{stat.percentage}%</td>
                        <td><small>{stat.countries}</small></td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              ) : (
                <p className="text-muted mt-2">No timezone data available</p>
              )}
            </div>
          )}

          {/* Favorites Table */}
          {favorites.length === 0 ? (
            <div className="text-center text-muted py-5">
              <i className="fas fa-inbox fa-3x mb-3"></i>
              <p>No favorites yet. Use the form above to lookup and save IP addresses.</p>
            </div>
          ) : (
            <div className="table-responsive">
              <table className="table table-hover">
                <thead>
                  <tr>
                    <th>IP Address</th>
                    <th>Country</th>
                    <th>City</th>
                    <th>Timezone</th>
                    <th>ISP</th>
                    <th>Date Added</th>
                  </tr>
                </thead>
                <tbody>
                  {favorites.map((fav) => (
                    <tr key={fav.id}>
                      <td>
                        <strong className="text-primary">{fav.ip_address}</strong>
                      </td>
                      <td>
                        {fav.country || 'N/A'}
                        {fav.country_code && <small className="text-muted"> ({fav.country_code})</small>}
                      </td>
                      <td>{fav.city || 'N/A'}</td>
                      <td>
                        {fav.timezone ? (
                          <span className="badge badge-info">{fav.timezone}</span>
                        ) : (
                          'N/A'
                        )}
                      </td>
                      <td><small>{fav.isp || 'N/A'}</small></td>
                      <td>
                        <small className="text-muted">
                          {this.formatDate(fav.date_created)}
                        </small>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {/* Reload Button */}
          <div className="mt-3 text-right">
            <button
              className="btn btn-sm btn-secondary"
              onClick={this.loadFavorites}
            >
              <i className="fas fa-sync-alt"></i> Reload
            </button>
          </div>
        </div>
      </div>
    );
  }
}
