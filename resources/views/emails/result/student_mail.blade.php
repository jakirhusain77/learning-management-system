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
                                            Dear {{$data['studentName']}},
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
                                            Please be informed that the
                                            evaluation of the assignment
                                            submitted on the topic
                                            <strong>{{$data['resultTopic']}}</strong>
                                            for the course
                                            <strong>{{$data['courseName']}}</strong>
                                            has been completed. Please download
                                            the same to have a look at the
                                            feedback shared by your evaluator.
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
                                            Find the scores for respective
                                            exercises below:
                                            <br />
                                            @foreach($data['scores'] as $key => $val)
                                            <strong>Exercise {{$val['serial_number']}}:</strong> {{$val['obtain_marks']}} <br>
                                            @endforeach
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
                                            In case you have any query on the
                                            evaluation, please feel free to
                                            connect with your evaluator or
                                            course anchor.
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
                                            Feel free to reach out to support
                                            for any further assistance.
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

                            <tr>
                                <td class="nopad"
                                style="font-family:'Open Sans', Avenir, Arial, sans-serif;font-size:16px;text-align:center;padding-left:10px;padding-right:10px;color:#333333;line-height:24px;font-weight:400;-moz-osx-font-smoothing: grayscale;">
                                
                                                                                    Kindly find your detailed feedback here by login the portal below
                                </br>
                                                                                        <a target="_blank"
                                                                                        style="text-decoration:none;color:#EC1C24;"
                                                                                        href="https://myassignments.lawsikho.in">myassignments.lawsikho.in</a>
                                                                                    
                                </td>
                            </tr>

                            <tr>
                                <td height="50"
                                    style="line-height:1px;font-size:1px;">
                                    &nbsp;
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
