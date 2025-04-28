                                            @include('emails.includes.header')


                                            <tr>
                          <td>
                            <table
                              width="100%"
                              bgcolor="#F8F8F8"
                              border="0"
                              cellspacing="0"
                              cellpadding="0"
                            >
                              <tbody>
                                <tr>
                                  <td width="25" class="em_hide">&nbsp;</td>
                                  <td valign="top" class="em_side_space">
                                    <table
                                      width="100%"
                                      border="0"
                                      cellspacing="0"
                                      cellpadding="0"
                                    >
                                      <tbody>
                                        <tr>
                                          <td
                                            height="25"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>

                                        <tr>
                                          <td
                                            class="em_dark_grey_txt"
                                            style="
                                              font-size: 20px;
                                              color: #000000;
                                              font-weight: 700;
                                              font-family: 'Roboto', sans-serif;
                                            "
                                          >
                                            Dear {{$enrollment->student->full_name}},
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            height="12"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>

                                        <tr>
                                          <td
                                            class="nopad"
                                            style="
                                              font-family: 'Roboto', sans-serif;
                                              font-size: 14px;
                                              color: #333333;
                                              line-height: 24px;
                                              font-weight: 400;
                                              margin: 0;
                                              padding: 0;
                                            "
                                          >
                                            Your enrollment under code
                                            <strong>{{$enrollment->enrollment_code}}</strong>
                                            for course ({{$enrollment->course->course_name}}) has
                                            been {{ $status == 'Deactivated' ? 'deactivated' : ($status == 'Activated' ? 'activated' : $status) }}
                                            @if($enrollment?->batch?->batch_date)
                                            for the batch
                                            <strong>{{$enrollment->batch->batch_date}}</strong>
                                            @endif
                                            .
                                          </td>
                                        </tr>

                                        <tr>
                                          <td
                                            height="12"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            class="nopad"
                                            style="
                                              font-family: 'Roboto', sans-serif;
                                              font-size: 14px;
                                              color: #333333;
                                              line-height: 24px;
                                              font-weight: 400;
                                              margin: 0;
                                              padding: 0;
                                            "
                                          >
                                            If you did not request the change or
                                            need any assistance, please contact
                                            our support team immediately.
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            height="25"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            class="nopad"
                                            style="
                                              font-family: 'Roboto', sans-serif;
                                              font-size: 14px;
                                              color: #333333;
                                              line-height: 24px;
                                              font-weight: 400;
                                              margin: 0;
                                              padding: 0;
                                            "
                                          >
                                            <strong>Regards,</strong>
                                            <br />
                                            Team LawSikho
                                          </td>
                                        </tr>
                                        <tr>
                                          <td
                                            height="25"
                                            style="
                                              line-height: 1px;
                                              font-size: 1px;
                                            "
                                          >
                                            &nbsp;
                                          </td>
                                        </tr>
                                      </tbody>
                                    </table>
                                  </td>

                                  <td width="50" class="em_hide">&nbsp;</td>
                                </tr>
                              </tbody>
                            </table>
                          </td>
                        </tr>


                                            

                                            @include('emails.includes.footer')

                                        </tbody>
                                    </table>
                                </td>
                            </tr>


                            <tr>
                                <td height="10" style="line-height:1px;font-size:1px;">&nbsp;</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <div style="display:none; white-space:nowrap; font:20px courier; color:#ffffff; background-color:#ffffff;">- - - - -
        - - - - - - - - - - - - - - - - - -
    </div>


</body>

</html>
